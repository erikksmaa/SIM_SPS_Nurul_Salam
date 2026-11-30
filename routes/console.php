<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Tugas otomatis (Sistem Otomatis)
|--------------------------------------------------------------------------
| Aktifkan di server dengan cron:  * * * * * cd /path-ke-proyek && php artisan schedule:run >> /dev/null 2>&1
*/

// Tagihan SPP terbit otomatis setiap tanggal 1 pukul 06.00
Schedule::command('sps:tagihan-bulanan')->monthlyOn(1, '06:00');

// Pengingat jatuh tempo H-3 setiap hari pukul 07.00
Schedule::command('sps:pengingat-tagihan --hari=3')->dailyAt('07:00');

// Cadangan database & berkas setiap hari pukul 01.00 (menyimpan N cadangan terakhir, lihat Pengaturan)
Schedule::command('sps:backup')->dailyAt('01:00')->withoutOverlapping();

// Presensi pegawai: rekap pagi ke kepala sekolah (bisa dimatikan di Pengaturan) & penutupan hari
Schedule::command('sps:rekap-presensi-pagi')->dailyAt('09:00');
Schedule::command('sps:tutup-presensi-pegawai')->dailyAt('23:00')->withoutOverlapping();

// Bersihkan notifikasi yang sudah dibaca lebih dari 90 hari
Schedule::call(fn () => DatabaseNotification::whereNotNull('read_at')
    ->where('read_at', '<', now()->subDays(90))->delete())->weekly();
