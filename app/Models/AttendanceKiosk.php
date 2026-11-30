<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Database\Factories\AttendanceKioskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Perangkat kios presensi (tablet/HP sekolah) yang menampilkan QR dinamis.
 * Kios terkunci ke satu perangkat lewat cookie terenkripsi berisi token perangkat.
 */
class AttendanceKiosk extends Model
{
    /** @use HasFactory<AttendanceKioskFactory> */
    use HasFactory, LogsActivity;

    protected $guarded = ['id'];

    protected $hidden = ['secret', 'device_token_hash', 'activation_token_hash'];

    protected $casts = [
        'secret' => 'encrypted',
        'is_active' => 'boolean',
        'last_seen_at' => 'datetime',
        'activation_expires_at' => 'datetime',
    ];

    /** Masa berlaku cookie perangkat kios (menit) = 1 tahun */
    public const DEVICE_COOKIE_MINUTES = 60 * 24 * 365;

    protected static function booted(): void
    {
        static::creating(function (self $kiosk) {
            $kiosk->secret ??= Str::random(64);
        });
    }

    public function cookieName(): string
    {
        return 'sps_kiosk_'.$this->id;
    }

    /** Membuat link aktivasi sekali pakai (berlaku 24 jam). Link lama otomatis tidak berlaku. */
    public function createActivationToken(): string
    {
        $token = Str::random(48);
        $this->forceFill([
            'activation_token_hash' => hash('sha256', $token),
            'activation_expires_at' => now()->addDay(),
        ])->save();

        return $token;
    }

    public static function findByActivationToken(string $token): ?self
    {
        return static::where('activation_token_hash', hash('sha256', $token))
            ->where('activation_expires_at', '>', now())
            ->where('is_active', true)
            ->first();
    }

    /** Mengikat kios ke perangkat baru; perangkat lama otomatis terlepas. Mengembalikan token perangkat mentah untuk cookie. */
    public function bindDevice(): string
    {
        $deviceToken = Str::random(64);
        $this->forceFill([
            'device_token_hash' => hash('sha256', $deviceToken),
            'activation_token_hash' => null,
            'activation_expires_at' => null,
            'last_seen_at' => now(),
        ])->save();

        return $deviceToken;
    }

    public function revokeDevice(): void
    {
        $this->forceFill(['device_token_hash' => null, 'activation_token_hash' => null, 'activation_expires_at' => null])->save();
    }

    public function deviceMatches(?string $deviceToken): bool
    {
        return $this->is_active
            && $this->device_token_hash
            && $deviceToken
            && hash_equals($this->device_token_hash, hash('sha256', $deviceToken));
    }

    public function requestIsFromDevice(Request $request): bool
    {
        return $this->deviceMatches($request->cookie($this->cookieName()));
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at?->greaterThan(now()->subMinutes(2)) ?? false;
    }

    public function touchSeen(): void
    {
        if (! $this->last_seen_at || $this->last_seen_at->lt(now()->subSeconds(30))) {
            $this->forceFill(['last_seen_at' => now()])->saveQuietly();
        }
    }

    public function activityLabel(): string
    {
        return 'Kios presensi: '.$this->name;
    }
}
