<?php

namespace App\Livewire\Staff;

use App\Models\AttendanceKiosk;
use App\Models\StaffAttendance;
use App\Services\StaffAttendanceService;
use App\Support\AttendanceResult;
use App\Support\KioskToken;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Halaman tujuan QR kios di HP pegawai.
 *
 * Token QR divalidasi saat link dibuka (sebelum login), lalu disimpan sebagai "tiket" sekali pakai
 * di sesi selama 3 menit. Dengan begitu pegawai yang harus login dulu tidak perlu memindai ulang.
 */
#[Layout('components.layouts.bare')]
#[Title('Presensi Pegawai')]
class Scan extends Component
{
    public const TICKET_KEY = 'staff_scan_ticket';

    public const TICKET_TTL = 180;

    /** idle (buka pemindai) | ready (siap dicatat) | confirm (pulang lebih awal) | done */
    #[Locked]
    public string $state = 'idle';

    /** @var array{code: string, title: string, message: string, tone: string}|null */
    #[Locked]
    public ?array $result = null;

    public string $reason = '';

    public function mount()
    {
        $request = request();

        if ($request->has('k') || $request->has('t')) {
            $this->storeTicket($request->query('k'), $request->query('t'));

            if (! auth()->check()) {
                session()->put('url.intended', route('staff.scan'));

                return $this->redirectRoute('login');
            }

            // Bersihkan token dari alamat agar muat ulang halaman tidak memakai token lama
            return $this->redirectRoute('staff.scan');
        }

        if (! auth()->check()) {
            session()->put('url.intended', route('staff.scan'));

            return $this->redirectRoute('login');
        }

        if ($error = session()->pull('staff_scan_error')) {
            $this->finish($error);
        } elseif (! auth()->user()->isStaff()) {
            $this->finish(AttendanceResult::fail('not_staff', 'Bukan akun pegawai', 'Presensi ini hanya untuk guru dan pegawai sekolah.')->toArray());
        } elseif ($this->ticket()) {
            $this->state = 'ready';
        }
    }

    protected function storeTicket(mixed $kioskId, mixed $token): void
    {
        $kiosk = is_numeric($kioskId) ? AttendanceKiosk::find((int) $kioskId) : null;

        $error = match (true) {
            $kiosk === null => AttendanceResult::fail('kiosk_unknown', 'QR tidak dikenali', 'QR ini bukan QR presensi sekolah. Pindai QR di layar kios presensi.'),
            ! $kiosk->is_active => AttendanceResult::fail('kiosk_inactive', 'Kios tidak aktif', 'Kios presensi ini sudah dinonaktifkan. Gunakan kios lain atau hubungi TU.'),
            ! KioskToken::verify($kiosk, is_string($token) ? $token : null) => AttendanceResult::fail('expired', 'QR sudah kedaluwarsa', 'Pindai ulang QR di layar kios. QR berganti otomatis setiap '.KioskToken::ttl().' detik.'),
            default => null,
        };

        session()->forget(self::TICKET_KEY);

        if ($error) {
            session()->put('staff_scan_error', $error->toArray());

            return;
        }

        session()->put(self::TICKET_KEY, ['kiosk_id' => $kiosk->id, 'at' => now()->getTimestamp()]);
    }

    /** @return array{kiosk_id: int, at: int}|null */
    protected function ticket(): ?array
    {
        $ticket = session(self::TICKET_KEY);

        return is_array($ticket) && ($ticket['at'] ?? 0) >= now()->getTimestamp() - self::TICKET_TTL ? $ticket : null;
    }

    public function submit(?float $lat = null, ?float $lng = null, ?float $accuracy = null, bool $confirmEarly = false): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        $limiterKey = 'presensi-scan:'.$user->id;
        if (RateLimiter::tooManyAttempts($limiterKey, 10)) {
            $this->finish(AttendanceResult::fail('rate_limited', 'Terlalu banyak percobaan', 'Tunggu '.RateLimiter::availableIn($limiterKey).' detik, lalu pindai ulang QR.')->toArray());

            return;
        }
        RateLimiter::hit($limiterKey, 60);

        $ticket = $this->ticket();
        $kiosk = $ticket ? AttendanceKiosk::find($ticket['kiosk_id']) : null;

        if (! $kiosk) {
            $this->finish(AttendanceResult::fail('expired', 'QR sudah kedaluwarsa', 'Waktu pemindaian habis. Pindai ulang QR di layar kios.')->toArray());

            return;
        }

        $result = app(StaffAttendanceService::class)->record($user, 'qr_kiosk', [
            'kiosk' => $kiosk,
            'lat' => $lat,
            'lng' => $lng,
            'accuracy' => $accuracy,
            'confirm_early' => $confirmEarly,
            'early_reason' => $this->reason,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        if ($result->needsConfirmation() || $result->code === 'reason_required') {
            $this->state = 'confirm';
            $this->result = $result->toArray();

            return;
        }

        // Tiket tetap disimpan bila pegawai masih bisa memperbaiki (izin lokasi / sedang diproses)
        if (! in_array($result->code, ['location_required', 'busy'], true)) {
            session()->forget(self::TICKET_KEY);
        }

        $this->finish($result->toArray(), keepReady: in_array($result->code, ['location_required', 'busy'], true));
    }

    public function rescan(): void
    {
        $this->state = 'idle';
        $this->result = null;
        $this->reason = '';
    }

    /** @param array{code: string, title: string, message: string, tone: string} $result */
    protected function finish(array $result, bool $keepReady = false): void
    {
        $this->result = $result;
        $this->state = $keepReady ? 'ready' : 'done';
        $this->reason = '';
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.staff.scan', [
            'today' => $user ? StaffAttendance::where('user_id', $user->id)->where('date', today()->toDateString())->first() : null,
            'geofence' => StaffAttendanceService::geofencePolicy(),
        ]);
    }
}
