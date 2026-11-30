<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings;
use App\Livewire\Dashboard;
use App\Livewire\Kiosk\Screen;
use App\Livewire\Staff\Attendance;
use App\Livewire\Staff\Kiosks;
use App\Livewire\Staff\QrCards;
use App\Livewire\Staff\Scan;
use App\Models\ActivityLog;
use App\Models\AttendanceKiosk;
use App\Models\Setting;
use App\Models\StaffAttendance;
use App\Models\StaffQrCard;
use App\Models\User;
use App\Services\StaffAttendanceService;
use App\Support\KioskToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/** Alur HTTP/Livewire presensi QR: pindai, kios, kartu, koreksi, dan hak akses. 7 Des 2026 = Senin. */
class StaffQrAttendanceFlowTest extends TestCase
{
    use RefreshDatabase;

    protected AttendanceKiosk $kiosk;

    protected User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-07 07:05:00'));
        $this->kiosk = AttendanceKiosk::factory()->create();
        $this->teacher = User::factory()->role('guru')->create();
    }

    protected function scanUrl(?AttendanceKiosk $kiosk = null, ?string $token = null): string
    {
        $kiosk ??= $this->kiosk;

        return route('staff.scan', ['k' => $kiosk->id, 't' => $token ?? KioskToken::current($kiosk)['token']]);
    }

    protected function withTicket(): void
    {
        session()->put(Scan::TICKET_KEY, ['kiosk_id' => $this->kiosk->id, 'at' => now()->getTimestamp()]);
    }

    // ---------------------------------------------------------------- Pindai

    public function test_guest_scanning_valid_qr_is_sent_to_login_and_keeps_ticket(): void
    {
        $this->get($this->scanUrl())->assertRedirect(route('login'));

        $this->assertSame($this->kiosk->id, session(Scan::TICKET_KEY)['kiosk_id']);
        $this->assertSame(route('staff.scan'), session('url.intended'));
    }

    public function test_logged_in_staff_is_redirected_to_clean_url_then_attendance_is_recorded(): void
    {
        $this->actingAs($this->teacher)->get($this->scanUrl())->assertRedirect(route('staff.scan'));

        Livewire::actingAs($this->teacher)->test(Scan::class)
            ->assertSet('state', 'ready')
            ->call('submit')
            ->assertSet('state', 'done')
            ->assertSet('result.code', 'checked_in')
            ->assertSee('Presensi datang tercatat');

        $record = StaffAttendance::sole();
        $this->assertSame('qr_kiosk', $record->check_in_method);
        $this->assertSame($this->kiosk->id, $record->check_in_kiosk_id);
        $this->assertNull(session(Scan::TICKET_KEY), 'Tiket hanya sekali pakai');
    }

    public function test_expired_qr_shows_specific_message(): void
    {
        $token = KioskToken::current($this->kiosk)['token'];
        Carbon::setTestNow(now()->addSeconds(70));

        $this->actingAs($this->teacher)->get($this->scanUrl(token: $token))->assertRedirect(route('staff.scan'));

        $this->actingAs($this->teacher)->get(route('staff.scan'))->assertOk()->assertSee('QR sudah kedaluwarsa')->assertSee('Pindai ulang QR di layar kios');
        $this->assertNull(session(Scan::TICKET_KEY));
    }

    public function test_qr_of_inactive_or_unknown_kiosk_is_rejected(): void
    {
        $inactive = AttendanceKiosk::factory()->inactive()->create();

        $this->actingAs($this->teacher)->get($this->scanUrl($inactive));
        $this->get(route('staff.scan'))->assertSee('Kios tidak aktif');

        $this->get(route('staff.scan', ['k' => 9999, 't' => str_repeat('a', 32)]));
        $this->get(route('staff.scan'))->assertSee('QR tidak dikenali');
    }

    public function test_token_from_another_kiosk_is_rejected(): void
    {
        $other = AttendanceKiosk::factory()->create();

        $this->actingAs($this->teacher)->get($this->scanUrl($other, KioskToken::current($this->kiosk)['token']));

        $this->get(route('staff.scan'))->assertSee('QR sudah kedaluwarsa');
        $this->assertSame(0, StaffAttendance::count());
    }

    public function test_ticket_expires_after_three_minutes(): void
    {
        $this->withTicket();
        Carbon::setTestNow(now()->addSeconds(Scan::TICKET_TTL + 1));

        Livewire::actingAs($this->teacher)->test(Scan::class)
            ->assertSet('state', 'idle')
            ->call('submit')
            ->assertSet('result.code', 'expired');
    }

    public function test_parent_account_cannot_record_staff_attendance(): void
    {
        $parent = User::factory()->role('wali')->create();
        $this->withTicket();

        Livewire::actingAs($parent)->test(Scan::class)->assertSet('result.code', 'not_staff');
        Livewire::actingAs($parent)->test(Scan::class)->call('submit')->assertSet('result.code', 'not_staff');

        $this->assertSame(0, StaffAttendance::count());
    }

    public function test_early_check_out_asks_for_reason_on_phone(): void
    {
        StaffAttendance::create(['user_id' => $this->teacher->id, 'date' => '2026-12-07', 'status' => 'H', 'check_in' => '07:00:00']);
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:00'));
        $this->withTicket();

        Livewire::actingAs($this->teacher)->test(Scan::class)
            ->call('submit')
            ->assertSet('state', 'confirm')
            ->set('reason', 'Tugas dinas ke UPTD')
            ->call('submit', null, null, null, true)
            ->assertSet('result.code', 'checked_out');

        $this->assertSame('Tugas dinas ke UPTD', StaffAttendance::sole()->early_leave_reason);
    }

    public function test_scan_submissions_are_rate_limited_per_user(): void
    {
        $component = Livewire::actingAs($this->teacher)->test(Scan::class);

        foreach (range(1, 10) as $i) {
            $component->call('submit');
        }

        $component->call('submit')->assertSet('result.code', 'rate_limited');
    }

    // ------------------------------------------------------------------- Kios

    public function test_kiosk_screen_requires_activated_device(): void
    {
        $this->get(route('kiosk.show', $this->kiosk))->assertOk()->assertSee('Perangkat belum diaktifkan')->assertDontSee('Pindai dengan kamera HP');
    }

    public function test_activation_link_get_does_not_bind_and_post_binds_device(): void
    {
        $token = $this->kiosk->createActivationToken();

        $this->get(route('kiosk.activate', $token))->assertOk()->assertSee('Aktifkan perangkat ini');
        $this->assertNull($this->kiosk->fresh()->device_token_hash, 'Pratinjau link (GET) tidak memakai token');

        $response = $this->post(route('kiosk.activate.store', $token));
        $response->assertRedirect(route('kiosk.show', $this->kiosk))->assertCookie($this->kiosk->cookieName());

        $this->assertNotNull($this->kiosk->fresh()->device_token_hash);
        $this->assertTrue(ActivityLog::where('action', 'activated')->exists());

        $this->post(route('kiosk.activate.store', $token))->assertSee('Link aktivasi tidak berlaku');
    }

    public function test_activated_device_sees_qr_and_never_receives_secret(): void
    {
        $device = $this->kiosk->bindDevice();

        $this->withCookie($this->kiosk->cookieName(), $device)->get(route('kiosk.show', $this->kiosk))
            ->assertOk()->assertSee('Pindai dengan kamera HP')->assertDontSee($this->kiosk->secret);

        $data = Livewire::withCookies([$this->kiosk->cookieName() => $device])
            ->test(Screen::class, ['kiosk' => $this->kiosk])
            ->call('token')->effects['returns'][0] ?? null;

        $this->assertStringContainsString('/presensi/scan?k='.$this->kiosk->id, $data['url']);
        $this->assertTrue(KioskToken::verify($this->kiosk, substr($data['url'], -32)));
        $this->assertStringNotContainsString($this->kiosk->secret, json_encode($data));
    }

    public function test_kiosk_requests_without_device_cookie_are_forbidden(): void
    {
        $device = $this->kiosk->bindDevice();
        $component = Livewire::withCookies([$this->kiosk->cookieName() => $device])->test(Screen::class, ['kiosk' => $this->kiosk]);

        $this->kiosk->revokeDevice();

        $component->call('token')->assertForbidden();
    }

    public function test_kiosk_scans_personal_card_and_rejects_revoked_card(): void
    {
        $device = $this->kiosk->bindDevice();
        $card = StaffQrCard::issueFor($this->teacher);
        $screen = Livewire::withCookies([$this->kiosk->cookieName() => $device])->test(Screen::class, ['kiosk' => $this->kiosk]);

        $result = $screen->call('scanCard', $card->payload())->effects['returns'][0];
        $this->assertSame('checked_in', $result['code']);
        $this->assertSame($this->teacher->name, $result['name']);
        $this->assertSame('qr_card', StaffAttendance::sole()->check_in_method);

        $card->revoke();
        $this->assertSame('card_revoked', $screen->call('scanCard', $card->payload())->effects['returns'][0]['code']);
        $this->assertSame('card_invalid', $screen->call('scanCard', 'SPSKARTU:1:palsu')->effects['returns'][0]['code']);
    }

    public function test_kiosk_poll_flashes_new_phone_scan(): void
    {
        $device = $this->kiosk->bindDevice();
        $screen = Livewire::withCookies([$this->kiosk->cookieName() => $device])->test(Screen::class, ['kiosk' => $this->kiosk]);

        Carbon::setTestNow(now()->addSeconds(20));
        app(StaffAttendanceService::class)->record($this->teacher, 'qr_kiosk', ['kiosk' => $this->kiosk]);

        $screen->call('poll')
            ->assertDispatched('kiosk-flash', name: $this->teacher->name, type: 'in')
            ->assertSee($this->teacher->name);
    }

    // ---------------------------------------------------- Halaman pengelolaan

    public function test_management_pages_are_limited_by_role(): void
    {
        $this->actingAs($this->teacher)->get(route('staff.kiosks'))->assertForbidden();
        $this->actingAs($this->teacher)->get(route('staff.cards'))->assertForbidden();
        $this->actingAs($this->teacher)->get(route('staff.attendance'))->assertForbidden();
        $this->actingAs($this->teacher)->get(route('staff.my-attendance'))->assertOk()->assertSee('Presensi saya');

        $tu = User::factory()->role('tu')->create();
        $this->actingAs($tu)->get(route('staff.kiosks'))->assertOk();
        $this->actingAs($tu)->get(route('staff.schedules'))->assertOk();
        $this->actingAs($tu)->get(route('staff.cards'))->assertOk();
        $this->actingAs($tu)->get(route('staff.attendance'))->assertOk();

        $parent = User::factory()->role('wali')->create();
        $this->actingAs($parent)->get(route('staff.my-attendance'))->assertForbidden();
    }

    public function test_activation_link_and_card_actions_are_audited(): void
    {
        $tu = User::factory()->role('tu')->create();

        Livewire::actingAs($tu)->test(Kiosks::class)->call('activationLink', $this->kiosk->id)->assertSet('activationFor', $this->kiosk->name);
        Livewire::actingAs($tu)->test(QrCards::class)->call('issue', $this->teacher->id)->call('revoke', $this->teacher->id);

        $this->assertSame(['issued', 'issued', 'revoked'], ActivityLog::whereIn('action', ['issued', 'revoked'])->orderBy('id')->pluck('action')->all());
        $this->assertNull($this->teacher->fresh()->activeQrCard);
    }

    public function test_staff_can_print_only_their_own_card(): void
    {
        StaffQrCard::issueFor($this->teacher);
        $colleague = User::factory()->role('tu')->create();
        StaffQrCard::issueFor($colleague);

        $this->actingAs($this->teacher)->get(route('staff.cards.print', ['pegawai' => [$this->teacher->id]]))->assertOk()->assertSee($this->teacher->name);
        $this->actingAs($this->teacher)->get(route('staff.cards.print', ['pegawai' => [$colleague->id]]))->assertForbidden();
        $this->actingAs($colleague)->get(route('staff.cards.print', ['pegawai' => [$this->teacher->id, $colleague->id]]))->assertOk()->assertSee($this->teacher->name);
    }

    public function test_manual_correction_in_recap_requires_reason_and_is_audited(): void
    {
        $kepsek = User::factory()->role('kepsek')->create();

        $component = Livewire::actingAs($kepsek)->test(Attendance::class)
            ->call('openDetail', $this->teacher->id, '2026-12-07')
            ->set('correction.status', 'H')
            ->set('correction.check_in', '07:00')
            ->set('correction.reason', '')
            ->call('saveCorrection')
            ->assertHasErrors(['correction.reason' => 'required']);

        $this->assertSame(0, StaffAttendance::count());

        $component->set('correction.reason', 'Lupa memindai, hadir sejak pagi')->call('saveCorrection')->assertHasNoErrors();

        $record = StaffAttendance::sole();
        $this->assertTrue($record->is_manual);
        $this->assertSame('manual', $record->check_in_method);
        $this->assertSame($kepsek->id, ActivityLog::where('action', 'corrected')->sole()->user_id);
    }

    public function test_recap_shows_late_minutes_and_method(): void
    {
        StaffAttendance::create(['user_id' => $this->teacher->id, 'date' => '2026-12-07', 'status' => 'H', 'check_in' => '07:40:00', 'check_in_method' => 'qr_kiosk', 'late_minutes' => 25]);
        $tu = User::factory()->role('tu')->create();

        Livewire::actingAs($tu)->test(Attendance::class)
            ->assertSee('1× ', false)
            ->assertSee('25′', false)
            ->call('openDetail', $this->teacher->id, '2026-12-07')
            ->assertSee('QR kios')
            ->assertSee('Terlambat 25 menit');
    }

    public function test_staff_attendance_csv_export(): void
    {
        StaffAttendance::create(['user_id' => $this->teacher->id, 'date' => '2026-12-07', 'status' => 'H', 'check_in' => '07:40:00', 'check_in_method' => 'qr_card', 'late_minutes' => 25]);

        $csv = $this->actingAs(User::factory()->role('tu')->create())
            ->get(route('exports.download', ['type' => 'staff-attendance', 'bulan' => '2026-12']))
            ->assertOk()->streamedContent();

        $this->assertStringContainsString($this->teacher->name, $csv);
        $this->assertStringContainsString('Kartu QR', $csv);
    }

    // ----------------------------------------------------------- Dashboard

    public function test_dashboard_one_click_check_in_is_disabled_when_qr_is_required(): void
    {
        Livewire::actingAs($this->teacher)->test(Dashboard::class)
            ->assertSee('Pindai QR')
            ->call('checkIn')
            ->assertDispatched('toast', type: 'error');

        $this->assertSame(0, StaffAttendance::count());

        Setting::put(['staff_qr_required' => '0']);

        Livewire::actingAs($this->teacher)->test(Dashboard::class)->call('checkIn');
        $this->assertSame('dashboard', StaffAttendance::sole()->check_in_method);
    }

    public function test_dashboard_shows_staff_presence_summary_to_principal(): void
    {
        StaffAttendance::create(['user_id' => $this->teacher->id, 'date' => '2026-12-07', 'status' => 'H', 'check_in' => '07:40:00', 'late_minutes' => 25]);
        $missing = User::factory()->role('bendahara')->create(['name' => 'Umi Kalsum']);

        Livewire::actingAs(User::factory()->role('kepsek')->create(['name' => 'Kepala Sekolah']))->test(Dashboard::class)
            ->assertSee('Pegawai hadir hari ini')
            ->assertSee('Umi Kalsum')
            ->assertSee('+25 mnt');
    }

    // ------------------------------------------------------------ Pengaturan

    public function test_settings_save_toggles_and_require_coordinates_for_geofence(): void
    {
        $admin = User::factory()->role('admin')->create();
        Setting::put(['school_name' => 'SPS Nurul Salam']);

        Livewire::actingAs($admin)->test(Settings::class)
            ->assertSet('s.staff_qr_required', true)
            ->set('s.staff_qr_required', false)
            ->set('s.staff_geofence', 'reject')
            ->call('save')
            ->assertHasErrors(['s.school_lat', 's.school_lng'])
            ->set('s.school_lat', '-6.98')
            ->set('s.school_lng', '109.65')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('0', setting('staff_qr_required'));
        $this->assertSame('reject', setting('staff_geofence'));
    }

    // -------------------------------------------------------------- Scheduler

    public function test_close_day_command_marks_absent_staff(): void
    {
        $this->artisan('sps:tutup-presensi-pegawai', ['--tanggal' => '2026-12-07'])->assertSuccessful();

        $this->assertSame('A', StaffAttendance::where('user_id', $this->teacher->id)->value('status'));
    }

    public function test_morning_recap_notifies_principal(): void
    {
        $kepsek = User::factory()->role('kepsek')->create();

        $this->artisan('sps:rekap-presensi-pagi')->assertSuccessful();

        $this->assertStringContainsString($this->teacher->name, $kepsek->notifications()->sole()->data['body'] ?? json_encode($kepsek->notifications()->sole()->data));
    }
}
