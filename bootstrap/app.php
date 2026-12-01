<?php

use App\Http\Middleware\EnsureStaff;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Hak akses: `permission:modul.aksi` (matriks peran × izin, config/hak_akses.php),
        // `staff` = semua pegawai, `role:wali` = portal orang tua (keduanya dikunci di kode).
        $middleware->alias([
            'permission' => PermissionMiddleware::class,
            'role' => RoleMiddleware::class,
            'staff' => EnsureStaff::class,
            'active' => EnsureUserIsActive::class,
        ]);

        // Tamu yang membuka halaman terproteksi diarahkan ke login,
        // pengguna yang sudah login dan membuka /login diarahkan ke dashboard.
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));

        // Di balik proxy/tunnel HTTPS (ngrok, Cloudflare, load balancer) isi TRUSTED_PROXIES di .env
        // (mis. "*" saat uji coba dengan tunnel) agar URL https & IP pegawai terbaca benar.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
