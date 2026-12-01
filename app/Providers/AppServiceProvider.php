<?php

namespace App\Providers;

use App\Http\Middleware\EnsureStaff;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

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
            PermissionMiddleware::class,
            RoleMiddleware::class,
            EnsureStaff::class,
            EnsureUserIsActive::class,
        ]);

        // Hak akses fitur memakai izin `modul.aksi` dari matriks peran × izin (spatie/laravel-permission,
        // config/hak_akses.php) — dipakai dengan @can('kas.kelola'), Gate::authorize('ppdb.setujui'),
        // atau middleware permission:. Izin terdaftar otomatis ke Gate oleh paket.

        // Membuka link QR presensi (GET); batas pencatatan 10/menit per pegawai ada di Livewire\Staff\Scan
        RateLimiter::for('presensi-scan', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
    }
}
