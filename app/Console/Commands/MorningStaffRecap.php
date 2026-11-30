<?php

namespace App\Console\Commands;

use App\Services\StaffAttendanceService;
use App\Support\Notifier;
use Illuminate\Console\Command;

class MorningStaffRecap extends Command
{
    protected $signature = 'sps:rekap-presensi-pagi';

    protected $description = 'Mengirim rekap pagi ke kepala sekolah: pegawai yang sudah hadir dan yang belum presensi';

    public function handle(StaffAttendanceService $service): int
    {
        if ((string) setting('staff_morning_recap', '1') !== '1') {
            $this->info('Rekap pagi dinonaktifkan di Pengaturan Sekolah.');

            return self::SUCCESS;
        }

        $summary = $service->todaySummary();

        if ($summary['expected']->isEmpty()) {
            $this->info('Hari ini bukan hari kerja.');

            return self::SUCCESS;
        }

        $body = 'Hadir '.$summary['present']->count().' dari '.$summary['expected']->count().' pegawai.';
        if ($summary['missing']->isNotEmpty()) {
            $body .= ' Belum presensi: '.$summary['missing']->pluck('name')->implode(', ').'.';
        }
        if ($summary['late']->isNotEmpty()) {
            $body .= ' Terlambat: '.$summary['late']->count().' orang.';
        }

        Notifier::roles(['kepsek'], 'Rekap presensi pegawai pagi ini', $body, route('staff.attendance'), 'fingerprint');
        $this->info($body);

        return self::SUCCESS;
    }
}
