<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AttendanceKiosk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Aktivasi perangkat kios lewat link sekali pakai.
 * GET hanya menampilkan konfirmasi (pratinjau link di aplikasi chat tidak ikut memakai token);
 * POST mengikat kios ke perangkat ini dengan cookie terenkripsi berlaku 1 tahun.
 */
class KioskActivationController extends Controller
{
    public function show(string $token): View
    {
        return view('kiosk.activate', ['kiosk' => AttendanceKiosk::findByActivationToken($token), 'token' => $token]);
    }

    public function store(Request $request, string $token): RedirectResponse|View
    {
        $kiosk = AttendanceKiosk::findByActivationToken($token);

        if (! $kiosk) {
            return view('kiosk.activate', ['kiosk' => null, 'token' => $token]);
        }

        $deviceToken = $kiosk->bindDevice();

        ActivityLog::record('activated', $kiosk, ['user_agent' => mb_substr((string) $request->userAgent(), 0, 255)],
            'Mengaktifkan perangkat untuk kios presensi '.$kiosk->name);

        return redirect()->route('kiosk.show', $kiosk)
            ->withCookie(cookie($kiosk->cookieName(), $deviceToken, AttendanceKiosk::DEVICE_COOKIE_MINUTES, secure: $request->isSecure(), httpOnly: true, sameSite: 'lax'));
    }
}
