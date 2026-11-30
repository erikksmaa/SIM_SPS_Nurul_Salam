<?php

namespace App\Livewire\Kiosk;

use App\Models\AttendanceKiosk;
use App\Models\StaffAttendance;
use App\Models\StaffQrCard;
use App\Services\StaffAttendanceService;
use App\Support\AttendanceResult;
use App\Support\KioskToken;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Layar kios presensi (tanpa login pengguna). Hanya perangkat yang sudah diaktifkan
 * yang dapat mengambil token QR dan memindai kartu. Data yang tampil: nama & jam hari ini.
 */
#[Layout('components.layouts.bare', ['kiosk' => true])]
#[Title('Kios Presensi')]
class Screen extends Component
{
    #[Locked]
    public AttendanceKiosk $kiosk;

    #[Locked]
    public bool $authorized = false;

    /** Waktu kejadian terakhir yang sudah ditampilkan sebagai konfirmasi di layar */
    public string $lastEventAt = '';

    public function mount(AttendanceKiosk $kiosk): void
    {
        $this->kiosk = $kiosk;
        $this->authorized = $kiosk->requestIsFromDevice(request());
        $this->lastEventAt = now()->format('H:i:s');

        if ($this->authorized) {
            $kiosk->touchSeen();
        }
    }

    /** Setiap request Livewire (polling, token, kartu) memeriksa ulang cookie perangkat */
    public function hydrate(): void
    {
        $this->kiosk->refresh();
        abort_unless($this->kiosk->requestIsFromDevice(request()), 403, 'Perangkat kios tidak dikenali atau sudah dicabut.');
    }

    /**
     * Token QR jendela sekarang. Secret kios tidak pernah dikirim ke klien.
     *
     * @return array{url: string, expires_in: int, ttl: int, server_time: int}
     */
    public function token(): array
    {
        $this->kiosk->touchSeen();
        $current = KioskToken::current($this->kiosk);

        return [
            'url' => route('staff.scan', ['k' => $this->kiosk->id, 't' => $current['token']]),
            'expires_in' => $current['expires_in'],
            'ttl' => $current['ttl'],
            'server_time' => now()->getTimestampMs(),
        ];
    }

    /**
     * Mode cadangan: kios memindai kartu QR pribadi pegawai.
     *
     * @return array{code: string, title: string, message: string, tone: string, name: ?string}
     */
    public function scanCard(string $payload, bool $confirmEarly = false, ?string $reason = null): array
    {
        $key = 'kiosk-card:'.$this->kiosk->id;
        if (RateLimiter::tooManyAttempts($key, 30)) {
            return [...AttendanceResult::fail('rate_limited', 'Terlalu banyak pemindaian', 'Tunggu '.RateLimiter::availableIn($key).' detik lalu coba lagi.')->toArray(), 'name' => null];
        }
        RateLimiter::hit($key, 60);

        $card = StaffQrCard::findByPayload($payload);

        $result = match (true) {
            $card === null => AttendanceResult::fail('card_invalid', 'Kartu tidak dikenali', 'Pastikan kartu QR pegawai sekolah ini, lalu coba lagi.'),
            ! $card->isActive() => AttendanceResult::fail('card_revoked', 'Kartu sudah dicabut', 'Kartu ini tidak berlaku lagi. Minta kartu baru ke TU.'),
            default => app(StaffAttendanceService::class)->record($card->user, 'qr_card', [
                'kiosk' => $this->kiosk,
                'confirm_early' => $confirmEarly,
                'early_reason' => $reason,
                'ip' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]),
        };

        if ($result->ok()) {
            $this->lastEventAt = now()->format('H:i:s');
        }

        return [...$result->toArray(), 'name' => $card?->user?->name];
    }

    /** Polling: memperbarui daftar & memunculkan konfirmasi untuk presensi baru dari HP pegawai */
    public function poll(): void
    {
        $this->kiosk->touchSeen();
        $latest = $this->events()->first();

        if ($latest && $latest['time'] > $this->lastEventAt) {
            $this->lastEventAt = $latest['time'];
            $this->dispatch('kiosk-flash', name: $latest['name'], type: $latest['type'], time: StaffAttendance::clock($latest['time']), late: $latest['late']);
        }
    }

    /**
     * Presensi hari ini di kios ini, terbaru dulu.
     *
     * @return Collection<int, array{name: string, type: string, time: string, late: int}>
     */
    protected function events(): Collection
    {
        if (! $this->authorized) {
            return collect();
        }

        $id = $this->kiosk->id;

        return StaffAttendance::with('user:id,name')
            ->where('date', today()->toDateString())
            ->where(fn ($q) => $q->where('check_in_kiosk_id', $id)->orWhere('check_out_kiosk_id', $id))
            ->get()
            ->flatMap(fn (StaffAttendance $r) => array_filter([
                $r->check_in_kiosk_id === $id && $r->check_in ? ['name' => $r->user?->name ?? '-', 'type' => 'in', 'time' => $r->check_in, 'late' => $r->late_minutes] : null,
                $r->check_out_kiosk_id === $id && $r->check_out ? ['name' => $r->user?->name ?? '-', 'type' => 'out', 'time' => $r->check_out, 'late' => 0] : null,
            ]))
            ->sortByDesc('time')
            ->values();
    }

    public function render()
    {
        return view('livewire.kiosk.screen', [
            'recent' => $this->events()->take(5),
        ]);
    }
}
