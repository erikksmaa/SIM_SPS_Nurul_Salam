<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\AttendanceKiosk;
use App\Models\StaffAttendance;
use App\Models\StaffLeave;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Support\AttendanceResult;
use App\Support\WorkCalendar;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Satu-satunya jalur pencatatan presensi pegawai (QR kios, kartu QR, dashboard, manual)
 * sehingga aturan hari kerja, libur, cuti, terlambat, dan pulang cepat selalu sama.
 * Waktu selalu diambil dari jam server.
 */
class StaffAttendanceService
{
    /** Kode status izin/sakit/cuti pada staff_attendances */
    public const LEAVE_STATUS = ['izin' => 'I', 'sakit' => 'S', 'cuti' => 'C'];

    /**
     * @param  array{kiosk?: ?AttendanceKiosk, lat?: ?float, lng?: ?float, accuracy?: ?float, confirm_early?: bool, early_reason?: ?string, ip?: ?string, user_agent?: ?string}  $context
     */
    public function record(User $user, string $method, array $context = []): AttendanceResult
    {
        $now = now();
        $kiosk = $context['kiosk'] ?? null;

        if (! $user->isStaff()) {
            return AttendanceResult::fail('not_staff', 'Bukan akun pegawai', 'Presensi ini hanya untuk guru dan pegawai sekolah.');
        }

        if (! $user->is_active) {
            return AttendanceResult::fail('inactive', 'Akun nonaktif', 'Akun Anda sedang dinonaktifkan. Hubungi admin sekolah.');
        }

        if (in_array($method, ['qr_kiosk', 'qr_card'], true) && (! $kiosk || ! $kiosk->is_active)) {
            return AttendanceResult::fail('kiosk_inactive', 'Kios tidak aktif', 'Kios presensi ini sudah dinonaktifkan. Gunakan kios lain atau hubungi TU.');
        }

        $schedule = WorkSchedule::for($user);
        if (! $schedule) {
            return AttendanceResult::fail('no_schedule', 'Jam kerja belum diatur', 'Minta TU mengatur jam kerja terlebih dahulu.');
        }

        if ($holiday = WorkCalendar::holidayOn($now)) {
            return AttendanceResult::fail('holiday', 'Hari ini libur', 'Hari ini tercatat libur: '.$holiday->title.'. Presensi tidak diperlukan.');
        }

        if (! $schedule->worksOn($now)) {
            return AttendanceResult::fail('not_workday', 'Bukan hari kerja', 'Hari '.WorkSchedule::DAYS[$now->isoWeekday()].' tidak termasuk jadwal kerja Anda.');
        }

        if ($leave = WorkCalendar::approvedLeaveOn($user, $now)) {
            return $this->onLeave(StaffLeave::TYPES[$leave->type] ?? $leave->type, $leave->end_date);
        }

        $geo = $this->checkLocation($method, $context);
        if ($geo instanceof AttendanceResult) {
            return $geo;
        }

        try {
            return DB::transaction(fn () => $this->write($user, $schedule, $method, $context, $geo, $now));
        } catch (UniqueConstraintViolationException) {
            return AttendanceResult::fail('busy', 'Coba sekali lagi', 'Presensi Anda sedang diproses. Pindai ulang QR dalam beberapa detik.');
        }
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  array<string, float|int|null>  $geo
     */
    protected function write(User $user, WorkSchedule $schedule, string $method, array $context, array $geo, Carbon $now): AttendanceResult
    {
        $date = $now->toDateString();
        $record = StaffAttendance::where('user_id', $user->id)->where('date', $date)->lockForUpdate()->first()
            ?? new StaffAttendance(['user_id' => $user->id, 'date' => $date]);

        if (in_array($record->status, ['I', 'S', 'C'], true)) {
            return $this->onLeave($record->status_label, null);
        }

        $meta = array_filter([
            'ip_address' => $context['ip'] ?? null,
            'user_agent' => isset($context['user_agent']) ? mb_substr((string) $context['user_agent'], 0, 255) : null,
        ]);
        $kioskId = ($context['kiosk'] ?? null)?->id;

        // ---- Presensi datang
        if (! $record->check_in) {
            $opensAt = $schedule->checkInStartOn($now);
            if ($now->lessThan($opensAt)) {
                return AttendanceResult::fail('too_early', 'Presensi belum dibuka', 'Presensi datang dibuka pukul '.$opensAt->format('H.i').'.');
            }

            $late = $schedule->lateMinutes($now);
            $record->fill([
                'status' => 'H',
                'check_in' => $now->format('H:i:s'),
                'check_in_method' => $method,
                'check_in_kiosk_id' => $kioskId,
                'late_minutes' => $late,
                'no_check_out' => false,
                ...$this->prefixed('check_in', $geo),
                ...$meta,
            ])->save();

            return new AttendanceResult(
                'checked_in',
                'Presensi datang tercatat',
                'Pukul '.$now->format('H.i').' — '.($late > 0 ? 'Terlambat '.$late.' menit' : 'Tepat waktu'),
                $late > 0 ? 'warning' : 'success',
                $record,
            );
        }

        // ---- Sudah lengkap
        if ($record->check_out) {
            return AttendanceResult::fail('already_done', 'Presensi hari ini sudah lengkap',
                'Anda sudah presensi datang '.StaffAttendance::clock($record->check_in).' dan pulang '.StaffAttendance::clock($record->check_out).'.');
        }

        // ---- Presensi pulang
        $checkInAt = Carbon::parse($date.' '.$record->check_in);
        $gap = max(0, (int) setting('staff_checkout_gap', 15));
        if (WorkSchedule::minutesBetween($checkInAt, $now) < $gap) {
            return AttendanceResult::fail('too_soon', 'Baru saja presensi datang',
                'Anda presensi datang pukul '.$checkInAt->format('H.i').'. Presensi pulang bisa dilakukan mulai pukul '.$checkInAt->copy()->addMinutes($gap)->format('H.i').'.');
        }

        $early = $schedule->earlyLeaveMinutes($checkInAt, $now);
        $reason = trim((string) ($context['early_reason'] ?? ''));

        if ($early > 0 && empty($context['confirm_early'])) {
            return new AttendanceResult('confirm_early', 'Pulang lebih awal?',
                'Jam pulang Anda pukul '.$schedule->checkOutOn($now)->format('H.i').'. Bila memang pulang sekarang, tuliskan alasannya.', 'confirm');
        }

        if ($early > 0 && $reason === '') {
            return AttendanceResult::fail('reason_required', 'Alasan wajib diisi', 'Tuliskan alasan pulang lebih awal, lalu kirim lagi.');
        }

        $record->fill([
            'check_out' => $now->format('H:i:s'),
            'check_out_method' => $method,
            'check_out_kiosk_id' => $kioskId,
            'early_leave_minutes' => $early,
            'early_leave_reason' => $early > 0 ? mb_substr($reason, 0, 255) : null,
            'no_check_out' => false,
            ...$this->prefixed('check_out', $geo),
            ...$meta,
        ])->save();

        return new AttendanceResult(
            'checked_out',
            'Presensi pulang tercatat',
            'Pukul '.$now->format('H.i').'. '.($early > 0 ? 'Pulang lebih awal '.$early.' menit.' : 'Terima kasih, hati-hati di jalan!'),
            $early > 0 ? 'warning' : 'success',
            $record,
        );
    }

    /**
     * Aturan geofence hanya untuk scan QR kios dari HP pegawai (kartu QR dipindai di kios sekolah).
     *
     * @param  array<string, mixed>  $context
     * @return AttendanceResult|array<string, float|int|null>
     */
    protected function checkLocation(string $method, array $context): AttendanceResult|array
    {
        $policy = static::geofencePolicy();

        if ($method !== 'qr_kiosk' || $policy === 'off') {
            return [];
        }

        $lat = isset($context['lat']) && is_numeric($context['lat']) ? (float) $context['lat'] : null;
        $lng = isset($context['lng']) && is_numeric($context['lng']) ? (float) $context['lng'] : null;
        $accuracy = isset($context['accuracy']) && is_numeric($context['accuracy']) ? (int) round((float) $context['accuracy']) : null;

        if ($lat === null || $lng === null) {
            return $policy === 'reject'
                ? AttendanceResult::fail('location_required', 'Lokasi diperlukan', 'Izinkan akses lokasi di browser, lalu pindai ulang QR di layar kios.')
                : [];
        }

        $schoolLat = setting('school_lat');
        $schoolLng = setting('school_lng');
        $distance = is_numeric($schoolLat) && is_numeric($schoolLng)
            ? (int) round(static::distanceInMeters((float) $schoolLat, (float) $schoolLng, $lat, $lng))
            : null;

        $radius = max(10, (int) setting('staff_geofence_radius', 150));

        // Ketidakpastian GPS dihitung paling banyak sebesar radius, agar akurasi buruk tidak otomatis lolos.
        if ($policy === 'reject' && $distance !== null && $distance - min($accuracy ?? 0, $radius) > $radius) {
            return AttendanceResult::fail('outside_area', 'Di luar area sekolah',
                'Lokasi Anda sekitar '.number_format($distance, 0, ',', '.').' m dari sekolah (batas '.$radius.' m). Presensi hanya bisa dilakukan di sekolah.');
        }

        return ['lat' => $lat, 'lng' => $lng, 'accuracy' => $accuracy, 'distance' => $distance];
    }

    /**
     * Koreksi/input manual oleh TU atau kepala sekolah. Alasan wajib dan tercatat di audit.
     *
     * @param  array{status: string, check_in?: ?string, check_out?: ?string}  $data
     */
    public function correct(User $target, CarbonInterface $date, array $data, string $reason, User $by): StaffAttendance
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new InvalidArgumentException('Alasan koreksi wajib diisi.');
        }

        $day = $date->toDateString();
        $record = StaffAttendance::firstOrNew(['user_id' => $target->id, 'date' => $day]);
        $tracked = ['status', 'check_in', 'check_out', 'late_minutes', 'early_leave_minutes', 'no_check_out'];
        $old = $record->exists ? $record->only($tracked) : [];

        $isPresent = $data['status'] === 'H';
        $checkIn = $isPresent && ! empty($data['check_in']) ? Carbon::parse($day.' '.$data['check_in'])->format('H:i:s') : null;
        $checkOut = $isPresent && $checkIn && ! empty($data['check_out']) ? Carbon::parse($day.' '.$data['check_out'])->format('H:i:s') : null;
        $schedule = WorkSchedule::for($target);

        $record->fill([
            'status' => $data['status'],
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'check_in_method' => $checkIn ? ($checkIn === $record->getOriginal('check_in') ? $record->check_in_method : 'manual') : null,
            'check_out_method' => $checkOut ? ($checkOut === $record->getOriginal('check_out') ? $record->check_out_method : 'manual') : null,
            'late_minutes' => $checkIn && $schedule ? $schedule->lateMinutes(Carbon::parse($day.' '.$checkIn)) : 0,
            'early_leave_minutes' => $checkIn && $checkOut && $schedule
                ? $schedule->earlyLeaveMinutes(Carbon::parse($day.' '.$checkIn), Carbon::parse($day.' '.$checkOut)) : 0,
            'no_check_out' => (bool) ($checkIn && ! $checkOut && $day < today()->toDateString()),
            'is_manual' => true,
            'manual_reason' => mb_substr($reason, 0, 255),
            'recorded_by' => $by->id,
        ])->save();

        ActivityLog::record('corrected', $record, [
            'old' => $old,
            'new' => $record->only($tracked),
            'reason' => $reason,
        ], 'Mengoreksi presensi '.$target->name.' '.tanggal($day, 'd M Y').': '.$reason);

        return $record;
    }

    /**
     * Penutupan hari (dijalankan scheduler malam): tandai A bagi pegawai tanpa presensi di hari kerja
     * dan tandai "tanpa presensi pulang" bagi yang hanya presensi datang.
     *
     * @return array{absent: int, no_check_out: int}
     */
    public function closeDay(CarbonInterface $date): array
    {
        $day = $date->toDateString();
        $counts = ['absent' => 0, 'no_check_out' => 0];

        if (WorkCalendar::holidayOn($date)) {
            return $counts;
        }

        $records = StaffAttendance::where('date', $day)->get()->keyBy('user_id');

        foreach (User::attendanceRequired()->with(['workSchedule', 'employee'])->get() as $user) {
            $schedule = WorkSchedule::for($user);
            if (! $schedule?->worksOn($date) || ($user->employee?->joined_at && $user->employee->joined_at->toDateString() > $day)) {
                continue;
            }

            $record = $records->get($user->id);

            if (! $record) {
                $leave = WorkCalendar::approvedLeaveOn($user, $date);
                StaffAttendance::create([
                    'user_id' => $user->id,
                    'date' => $day,
                    'status' => $leave ? self::LEAVE_STATUS[$leave->type] : 'A',
                    'note' => $leave ? $leave->reason : 'Tanpa presensi (ditandai otomatis)',
                ]);
                $counts['absent'] += $leave ? 0 : 1;

                continue;
            }

            if ($record->status === 'H' && $record->check_in && ! $record->check_out && ! $record->no_check_out) {
                $record->update(['no_check_out' => true]);
                $counts['no_check_out']++;
            }
        }

        return $counts;
    }

    /**
     * Ringkasan kehadiran pegawai hari ini untuk dashboard & rekap pagi.
     *
     * @return array{expected: Collection<int, User>, present: Collection<int, User>, missing: Collection<int, User>, late: Collection<int, StaffAttendance>, on_leave: Collection<int, User>}
     */
    public function todaySummary(): array
    {
        $today = today();
        $empty = ['expected' => collect(), 'present' => collect(), 'missing' => collect(), 'late' => collect(), 'on_leave' => collect()];

        if (WorkCalendar::holidayOn($today)) {
            return $empty;
        }

        $records = StaffAttendance::with('user')->where('date', $today->toDateString())->get()->keyBy('user_id');
        $leaveUserIds = StaffLeave::where('status', 'approved')->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today)->pluck('user_id');

        $staff = User::attendanceRequired()->with('workSchedule')->orderBy('name')->get()
            ->filter(fn (User $u) => WorkSchedule::for($u)?->worksOn($today));

        $onLeave = $staff->filter(fn (User $u) => $leaveUserIds->contains($u->id) || in_array($records->get($u->id)?->status, ['I', 'S', 'C'], true));
        $expected = $staff->diff($onLeave);
        $present = $expected->filter(fn (User $u) => $records->get($u->id)?->check_in);

        return [
            'expected' => $expected->values(),
            'present' => $present->values(),
            'missing' => $expected->diff($present)->values(),
            'late' => $records->filter(fn (StaffAttendance $r) => $r->late_minutes > 0)->sortByDesc('late_minutes')->values(),
            'on_leave' => $onLeave->values(),
        ];
    }

    public static function geofencePolicy(): string
    {
        $policy = (string) setting('staff_geofence', 'off');

        return in_array($policy, ['off', 'log', 'reject'], true) ? $policy : 'off';
    }

    public static function qrRequired(): bool
    {
        return (string) setting('staff_qr_required', '1') === '1';
    }

    /** Jarak dua koordinat (rumus Haversine), dalam meter */
    public static function distanceInMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    protected function onLeave(string $label, ?CarbonInterface $until): AttendanceResult
    {
        return AttendanceResult::fail('on_leave', 'Anda tercatat '.mb_strtolower($label).' hari ini',
            'Anda tercatat '.mb_strtolower($label).' hari ini'.($until ? ' (s.d. '.tanggal($until, 'd M').')' : '').'. Bila sudah masuk kembali, hubungi TU untuk membatalkan.');
    }

    /**
     * @param  array<string, float|int|null>  $geo
     * @return array<string, float|int|null>
     */
    protected function prefixed(string $prefix, array $geo): array
    {
        return collect($geo)->mapWithKeys(fn ($value, $key) => [$prefix.'_'.$key => $value])->all();
    }
}
