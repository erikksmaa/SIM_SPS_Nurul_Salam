<?php

namespace App\Providers;

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('helpers.php');
    }

    public function boot(): void
    {
        // Bahasa Indonesia untuk nama hari/bulan (Senin, November, dst.)
        Carbon::setLocale(config('app.locale', 'id'));

        Paginator::useTailwind();

        // Middleware hak akses tetap dijalankan pada setiap request update Livewire
        Livewire::addPersistentMiddleware([
            EnsureRole::class,
            EnsureUserIsActive::class,
        ]);

        // Gate sederhana per kemampuan. Dipakai dengan @can('kelola-keuangan') atau Gate::authorize().
        $abilities = [
            'kelola-pengguna' => ['admin'],
            'kelola-website' => ['admin', 'tu', 'kepsek'],
            'kelola-master' => ['admin', 'tu'],
            'kelola-ppdb' => ['tu'],
            'putuskan-ppdb' => ['kepsek'],
            'kelola-siswa' => ['tu'],
            'lihat-siswa' => ['admin', 'kepsek', 'tu', 'guru', 'bendahara'],
            'kelola-kelompok' => ['tu'],
            'kelola-pegawai' => ['tu'],
            'setujui' => ['kepsek'],
            'kelola-presensi' => ['guru'],
            'kelola-pembelajaran' => ['guru'],
            'kelola-keuangan' => ['bendahara'],
            'lihat-keuangan' => ['bendahara', 'kepsek', 'tu'],
            'kelola-pengumuman' => ['admin', 'kepsek', 'tu', 'guru'],
            'lihat-audit' => ['admin', 'kepsek'],
            'kelola-surat' => ['tu'],
            'kelola-arsip' => ['admin', 'kepsek', 'tu'],
            'kelola-jadwal' => ['tu', 'kepsek'],
            'kelola-backup' => ['admin'],
            'kelola-kios' => ['admin', 'tu'],                    // kios presensi & jam kerja
            'kelola-kartu-qr' => ['tu'],
            'kelola-presensi-pegawai' => ['tu', 'kepsek'],      // koreksi/input manual presensi pegawai
        ];

        foreach ($abilities as $ability => $roles) {
            Gate::define($ability, fn (User $user) => $user->hasRole(...$roles));
        }

        // Membuka link QR presensi (GET); batas pencatatan 10/menit per pegawai ada di Livewire\Staff\Scan
        RateLimiter::for('presensi-scan', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
    }
}
