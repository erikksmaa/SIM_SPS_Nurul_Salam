<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hanya pegawai (punya peran selain peran portal orang tua). Aturan ini dikunci di kode,
 * tidak diatur dari matriks hak akses. Contoh: ->middleware('staff')
 */
class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isStaff(), 403, 'Anda tidak memiliki akses ke halaman ini.');

        return $next($request);
    }
}
