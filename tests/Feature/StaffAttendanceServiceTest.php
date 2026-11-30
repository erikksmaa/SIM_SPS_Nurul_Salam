<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AttendanceKiosk;
use App\Models\Employee;
use App\Models\Event;
use App\Models\Setting;
use App\Models\StaffAttendance;
use App\Models\StaffLeave;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\StaffAttendanceService;
use App\Support\AttendanceResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Jadwal default dari migrasi: Senin–Sabtu, dibuka 06.30, masuk 07.15, toleransi 10 menit,
 * pulang 11.30, kerja minimal 240 menit. 7 Desember 2026 = Senin.
 */
class StaffAttendanceServiceTest extends TestCase
{
    use RefreshDatabase;

    protected StaffAttendanceService $service;

    protected AttendanceKiosk $kiosk;

    protected User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(StaffAttendanceService::class);
        $this->kiosk = AttendanceKiosk::factory()->create();
        $this->teacher = User::factory()->role('guru')->create();
    }

    protected function scanAt(string $time, array $context = [], ?User $user = null, string $method = 'qr_kiosk'): AttendanceResult
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 '.$time));

        return $this->service->record($user ?? $this->teacher, $method, ['kiosk' => $this->kiosk, ...$context]);
    }

    public function test_first_scan_checks_in_second_checks_out_third_is_rejected(): void
    {
        $this->assertSame('checked_in', $this->scanAt('07:05')->code);
        $this->assertSame('checked_out', $this->scanAt('11:35')->code);
        $this->assertSame('already_done', $this->scanAt('11:50')->code);

        $record = StaffAttendance::sole();
        $this->assertSame('H', $record->status);
        $this->assertSame('07:05:00', $record->check_in);
        $this->assertSame('11:35:00', $record->check_out);
        $this->assertSame('qr_kiosk', $record->check_in_method);
        $this->assertSame($this->kiosk->id, $record->check_out_kiosk_id);
        $this->assertSame(0, $record->late_minutes);
        $this->assertSame(0, $record->early_leave_minutes);
    }

    public function test_check_in_within_tolerance_is_on_time(): void
    {
        $result = $this->scanAt('07:25');

        $this->assertSame('success', $result->tone);
        $this->assertSame(0, $result->record->late_minutes);
        $this->assertStringContainsString('Tepat waktu', $result->message);
    }

    public function test_late_minutes_are_counted_from_check_in_time(): void
    {
        $result = $this->scanAt('07:29');

        $this->assertSame('warning', $result->tone);
        $this->assertSame(14, $result->record->late_minutes);
        $this->assertStringContainsString('Terlambat 14 menit', $result->message);
    }

    public function test_check_in_before_opening_time_is_rejected(): void
    {
        $this->assertSame('too_early', $this->scanAt('06:10')->code);
        $this->assertSame(0, StaffAttendance::count());
    }

    public function test_second_scan_right_after_check_in_is_rejected_as_duplicate(): void
    {
        $this->scanAt('07:00');

        $this->assertSame('too_soon', $this->scanAt('07:05')->code);
        $this->assertNull(StaffAttendance::sole()->check_out);
    }

    public function test_early_leave_requires_confirmation_and_reason(): void
    {
        $this->scanAt('07:00');

        $this->assertSame('confirm_early', $this->scanAt('10:00')->code);
        $this->assertSame('reason_required', $this->scanAt('10:00', ['confirm_early' => true])->code);
        $this->assertNull(StaffAttendance::sole()->check_out);

        $result = $this->scanAt('10:00', ['confirm_early' => true, 'early_reason' => 'Mengantar anak ke puskesmas']);

        $this->assertSame('checked_out', $result->code);
        $this->assertSame(90, $result->record->early_leave_minutes);
        $this->assertSame('Mengantar anak ke puskesmas', $result->record->early_leave_reason);
    }

    public function test_early_leave_also_counts_minimum_work_duration(): void
    {
        $this->scanAt('08:30');

        // Setelah jam pulang, tetapi baru 3 jam 15 menit bekerja (minimal 240 menit)
        $result = $this->scanAt('11:45', ['confirm_early' => true, 'early_reason' => 'Rapat dinas']);

        $this->assertSame(45, $result->record->early_leave_minutes);
    }

    public function test_custom_work_schedule_is_used_for_assigned_staff(): void
    {
        $schedule = WorkSchedule::factory()->create(['check_in_time' => '08:00:00', 'late_tolerance_minutes' => 0, 'check_out_time' => '12:00:00', 'min_work_minutes' => 0]);
        $this->teacher->update(['work_schedule_id' => $schedule->id]);

        $this->assertSame(5, $this->scanAt('08:05', user: $this->teacher->fresh())->record->late_minutes);
    }

    public function test_parent_and_inactive_staff_are_rejected(): void
    {
        $this->assertSame('not_staff', $this->scanAt('07:00', user: User::factory()->role('wali')->create())->code);
        $this->assertSame('inactive', $this->scanAt('07:00', user: User::factory()->role('tu')->inactive()->create())->code);
        $this->assertSame(0, StaffAttendance::count());
    }

    public function test_inactive_kiosk_is_rejected(): void
    {
        $this->kiosk->update(['is_active' => false]);

        $this->assertSame('kiosk_inactive', $this->scanAt('07:00')->code);
    }

    public function test_scan_on_holiday_is_rejected(): void
    {
        Event::create(['title' => 'Libur Maulid Nabi', 'type' => 'libur', 'start_at' => '2026-12-07 00:00:00', 'is_holiday' => true]);

        $result = $this->scanAt('07:00');

        $this->assertSame('holiday', $result->code);
        $this->assertStringContainsString('Libur Maulid Nabi', $result->message);
    }

    public function test_multi_day_holiday_covers_every_day(): void
    {
        Event::create(['title' => 'Libur semester', 'type' => 'libur', 'start_at' => '2026-12-05 00:00:00', 'end_at' => '2026-12-09 00:00:00', 'is_holiday' => true]);

        $this->assertSame('holiday', $this->scanAt('07:00')->code);
    }

    public function test_scan_on_non_working_day_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-06 07:00')); // Minggu

        $this->assertSame('not_workday', $this->service->record($this->teacher, 'qr_kiosk', ['kiosk' => $this->kiosk])->code);
    }

    public function test_staff_on_approved_leave_is_rejected_politely(): void
    {
        StaffLeave::create(['user_id' => $this->teacher->id, 'type' => 'cuti', 'start_date' => '2026-12-07', 'end_date' => '2026-12-09', 'reason' => 'Cuti melahirkan', 'status' => 'approved']);

        $result = $this->scanAt('07:00');

        $this->assertSame('on_leave', $result->code);
        $this->assertStringContainsString('cuti hari ini (s.d. 09 Des)', $result->message);
        $this->assertSame(0, StaffAttendance::count());
    }

    public function test_pending_leave_does_not_block_scan(): void
    {
        StaffLeave::create(['user_id' => $this->teacher->id, 'type' => 'izin', 'start_date' => '2026-12-07', 'end_date' => '2026-12-07', 'reason' => 'Acara keluarga', 'status' => 'pending']);

        $this->assertSame('checked_in', $this->scanAt('07:00')->code);
    }

    // ------------------------------------------------------------------ Geofence

    protected function enableGeofence(string $policy): void
    {
        // Titik sekolah contoh; 0,001° lintang ≈ 111 m
        Setting::put(['staff_geofence' => $policy, 'school_lat' => '-6.9800000', 'school_lng' => '109.6500000', 'staff_geofence_radius' => '150']);
    }

    public function test_geofence_accepts_scan_inside_radius_and_stores_location(): void
    {
        $this->enableGeofence('reject');

        $result = $this->scanAt('07:00', ['lat' => -6.9805, 'lng' => 109.6500, 'accuracy' => 12]);

        $this->assertSame('checked_in', $result->code);
        $this->assertEqualsWithDelta(56, $result->record->check_in_distance, 2);
        $this->assertSame(12, $result->record->check_in_accuracy);
        $this->assertEqualsWithDelta(-6.9805, $result->record->check_in_lat, 0.0000001);
    }

    public function test_geofence_reject_mode_refuses_scan_outside_radius(): void
    {
        $this->enableGeofence('reject');

        $result = $this->scanAt('07:00', ['lat' => -6.9900, 'lng' => 109.6500, 'accuracy' => 10]);

        $this->assertSame('outside_area', $result->code);
        $this->assertSame(0, StaffAttendance::count());
    }

    public function test_geofence_reject_mode_requires_location(): void
    {
        $this->enableGeofence('reject');

        $this->assertSame('location_required', $this->scanAt('07:00')->code);
    }

    public function test_geofence_poor_accuracy_does_not_bypass_the_radius(): void
    {
        $this->enableGeofence('reject');

        // ±1,1 km dari sekolah dengan akurasi 5 km: tetap ditolak (kredit akurasi maks. sebesar radius)
        $this->assertSame('outside_area', $this->scanAt('07:00', ['lat' => -6.9900, 'lng' => 109.6500, 'accuracy' => 5000])->code);
    }

    public function test_geofence_log_mode_records_scan_outside_radius(): void
    {
        $this->enableGeofence('log');

        $result = $this->scanAt('07:00', ['lat' => -6.9900, 'lng' => 109.6500, 'accuracy' => 10]);

        $this->assertSame('checked_in', $result->code);
        $this->assertEqualsWithDelta(1112, $result->record->check_in_distance, 5);
    }

    public function test_geofence_does_not_apply_to_card_scans_at_kiosk(): void
    {
        $this->enableGeofence('reject');

        $this->assertSame('checked_in', $this->scanAt('07:00', method: 'qr_card')->code);
    }

    // ------------------------------------------------------------- Tutup hari

    public function test_close_day_marks_absent_and_missing_check_out(): void
    {
        $absent = User::factory()->role('tu')->create();
        $onLeave = User::factory()->role('bendahara')->create();
        $admin = User::factory()->role('admin')->create();
        StaffLeave::create(['user_id' => $onLeave->id, 'type' => 'sakit', 'start_date' => '2026-12-07', 'end_date' => '2026-12-07', 'reason' => 'Demam', 'status' => 'approved']);

        $this->scanAt('07:00'); // guru hanya presensi datang

        $counts = $this->service->closeDay(Carbon::parse('2026-12-07'));

        $this->assertSame(['absent' => 1, 'no_check_out' => 1], $counts);
        $this->assertSame('A', StaffAttendance::where('user_id', $absent->id)->value('status'));
        $this->assertSame('S', StaffAttendance::where('user_id', $onLeave->id)->value('status'));
        $this->assertTrue(StaffAttendance::where('user_id', $this->teacher->id)->value('no_check_out'));
        $this->assertFalse(StaffAttendance::where('user_id', $admin->id)->exists(), 'Admin tidak ikut rekap presensi');
    }

    public function test_close_day_is_idempotent(): void
    {
        User::factory()->role('tu')->create();

        $this->service->closeDay(Carbon::parse('2026-12-07'));
        $second = $this->service->closeDay(Carbon::parse('2026-12-07'));

        $this->assertSame(['absent' => 0, 'no_check_out' => 0], $second);
    }

    public function test_close_day_skips_holidays_non_working_days_and_staff_not_yet_joined(): void
    {
        $newcomer = User::factory()->role('tu')->create();
        Employee::create(['user_id' => $newcomer->id, 'position' => 'Staf TU', 'joined_at' => '2026-12-10']);

        $this->service->closeDay(Carbon::parse('2026-12-06')); // Minggu
        $this->service->closeDay(Carbon::parse('2026-12-07'));

        $this->assertFalse(StaffAttendance::where('user_id', $newcomer->id)->exists());
        $this->assertFalse(StaffAttendance::where('date', '2026-12-06')->exists());

        Event::create(['title' => 'Libur', 'type' => 'libur', 'start_at' => '2026-12-08 00:00:00', 'is_holiday' => true]);
        $this->service->closeDay(Carbon::parse('2026-12-08'));
        $this->assertFalse(StaffAttendance::where('date', '2026-12-08')->exists());
    }

    // ---------------------------------------------------------- Koreksi manual

    public function test_manual_correction_requires_reason(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->correct($this->teacher, Carbon::parse('2026-12-07'), ['status' => 'H', 'check_in' => '07:00'], '  ', User::factory()->role('tu')->create());
    }

    public function test_manual_correction_recalculates_and_is_audited(): void
    {
        $tu = User::factory()->role('tu')->create();
        $this->actingAs($tu);
        $this->scanAt('07:40');

        $record = $this->service->correct($this->teacher, Carbon::parse('2026-12-07'),
            ['status' => 'H', 'check_in' => '07:10', 'check_out' => '11:30'], 'Kios mati listrik, jam datang sesuai buku tamu', $tu);

        $this->assertTrue($record->is_manual);
        $this->assertSame(0, $record->late_minutes);
        $this->assertSame('manual', $record->check_in_method);
        $this->assertSame('manual', $record->check_out_method);
        $this->assertSame($tu->id, $record->recorded_by);

        $log = ActivityLog::where('action', 'corrected')->sole();
        $this->assertSame($tu->id, $log->user_id);
        $this->assertSame('07:40:00', $log->properties['old']['check_in']);
        $this->assertSame('Kios mati listrik, jam datang sesuai buku tamu', $log->properties['reason']);
    }

    public function test_today_summary_counts_present_missing_and_late(): void
    {
        $missing = User::factory()->role('tu')->create();
        $this->scanAt('07:40');

        $summary = $this->service->todaySummary();

        $this->assertCount(2, $summary['expected']);
        $this->assertTrue($summary['present']->contains($this->teacher));
        $this->assertTrue($summary['missing']->contains($missing));
        $this->assertSame(25, $summary['late']->first()->late_minutes);
    }
}
