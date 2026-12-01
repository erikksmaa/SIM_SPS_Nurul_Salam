<?php

namespace Database\Seeders;

use App\Models\AttendanceKiosk;
use App\Models\StaffAttendance;
use App\Models\StaffQrCard;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Support\WorkCalendar;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data contoh presensi pegawai QR: satu kios, jadwal default, kartu QR semua pegawai,
 * dan presensi 2 pekan terakhir (tepat waktu, terlambat, pulang cepat, izin, alpa, manual).
 * Bisa dijalankan terpisah: php artisan db:seed --class=StaffAttendanceDemoSeeder
 * JANGAN dijalankan di server produksi.
 */
class StaffAttendanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        $kiosk = AttendanceKiosk::firstOrCreate(['name' => 'Kios Ruang Guru'], ['location' => 'Dekat pintu masuk', 'is_active' => true]);

        $schedule = WorkSchedule::default() ?? WorkSchedule::create(['name' => 'Jam kerja umum', 'is_default' => true]);
        $schedule->update([
            'days' => [1, 2, 3, 4, 5, 6], 'check_in_start' => '06:30:00', 'check_in_time' => '07:15:00',
            'late_tolerance_minutes' => 10, 'check_out_time' => '11:30:00', 'min_work_minutes' => 240,
        ]);

        $staff = User::attendanceRequired()->orderBy('id')->get();
        $tu = $staff->first(fn (User $user) => $user->hasRole('tu'));

        foreach ($staff as $user) {
            if (! $user->activeQrCard()->exists()) {
                StaffQrCard::issueFor($user);
            }
        }

        $manualDone = false;

        foreach ($staff as $index => $user) {
            foreach (WorkCalendar::workdaysBetween($user, today()->subDays(14), today()->subDay()) as $day) {
                if (StaffAttendance::where('user_id', $user->id)->where('date', $day->toDateString())->exists()) {
                    continue; // jangan timpa data nyata / izin yang sudah disetujui
                }

                $roll = crc32($user->id.'|'.$day->toDateString()) % 100;
                $base = ['user_id' => $user->id, 'date' => $day->toDateString()];

                if ($roll < 3) {
                    StaffAttendance::create($base + ['status' => 'A', 'note' => 'Tanpa presensi (ditandai otomatis)']);

                    continue;
                }

                if ($roll < 7) {
                    StaffAttendance::create($base + ['status' => $roll % 2 ? 'I' : 'S', 'note' => $roll % 2 ? 'Keperluan keluarga' : 'Demam']);

                    continue;
                }

                $checkInAt = $schedule->checkInOn($day);
                $in = $roll >= 82 ? $checkInAt->copy()->addMinutes(12 + $roll % 30) : $checkInAt->copy()->subMinutes(5 + $roll % 35);
                $out = $schedule->checkOutOn($day)->addMinutes($roll % 25);
                $early = $roll >= 7 && $roll < 11;
                $noCheckOut = $roll >= 11 && $roll < 13;
                if ($early) {
                    $out = $schedule->checkOutOn($day)->subMinutes(20 + $roll * 5);
                }
                $method = ($index + $roll) % 9 === 0 ? 'qr_card' : 'qr_kiosk';

                $record = [
                    'status' => 'H',
                    'check_in' => $in->format('H:i:s'),
                    'check_in_method' => $method,
                    'check_in_kiosk_id' => $kiosk->id,
                    'late_minutes' => $schedule->lateMinutes($in),
                    'check_out' => $noCheckOut ? null : $out->format('H:i:s'),
                    'check_out_method' => $noCheckOut ? null : $method,
                    'check_out_kiosk_id' => $noCheckOut ? null : $kiosk->id,
                    'early_leave_minutes' => $noCheckOut ? 0 : $schedule->earlyLeaveMinutes($in, $out),
                    'early_leave_reason' => $early ? 'Mengantar anak ke puskesmas' : null,
                    'no_check_out' => $noCheckOut,
                    'ip_address' => '192.168.1.'.(20 + $index),
                    'user_agent' => 'Mozilla/5.0 (Linux; Android 13) Chrome/120 Mobile',
                ];

                if (! $manualDone && $tu && $user->id !== $tu->id && $roll >= 13 && $roll < 60) {
                    $record = array_merge($record, [
                        'check_in_method' => 'manual', 'check_in_kiosk_id' => null, 'is_manual' => true,
                        'manual_reason' => 'Kios mati listrik, jam datang sesuai buku tamu', 'recorded_by' => $tu->id,
                    ]);
                    $manualDone = true;
                }

                StaffAttendance::create($base + $record);
            }
        }

        // Presensi pagi ini untuk sebagian pegawai agar dashboard & layar kios terisi
        if (WorkCalendar::isWorkday($staff->first() ?? new User, today()) && now()->greaterThan($schedule->checkInOn(today()))) {
            foreach ($staff->take(max(1, $staff->count() - 2)) as $index => $user) {
                $in = Carbon::parse(today()->toDateString().' '.$schedule->check_in_time)->subMinutes(10 - $index * 7);
                StaffAttendance::firstOrCreate(['user_id' => $user->id, 'date' => today()->toDateString()], [
                    'status' => 'H', 'check_in' => $in->format('H:i:s'), 'check_in_method' => 'qr_kiosk',
                    'check_in_kiosk_id' => $kiosk->id, 'late_minutes' => $schedule->lateMinutes($in),
                ]);
            }
        }
    }
}
