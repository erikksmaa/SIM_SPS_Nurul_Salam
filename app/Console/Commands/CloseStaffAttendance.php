<?php

namespace App\Console\Commands;

use App\Services\StaffAttendanceService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class CloseStaffAttendance extends Command
{
    protected $signature = 'sps:tutup-presensi-pegawai {--tanggal= : Tanggal yang ditutup (Y-m-d), default hari ini}';

    protected $description = 'Menandai A bagi pegawai tanpa presensi di hari kerja dan menandai yang tidak presensi pulang';

    public function handle(StaffAttendanceService $service): int
    {
        $date = $this->option('tanggal') ? Carbon::parse($this->option('tanggal')) : today();

        $counts = $service->closeDay($date);

        $this->info('Presensi pegawai '.tanggal($date).' ditutup: '.$counts['absent'].' tanpa keterangan, '.$counts['no_check_out'].' tanpa presensi pulang.');

        return self::SUCCESS;
    }
}
