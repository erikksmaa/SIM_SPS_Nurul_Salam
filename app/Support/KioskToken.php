<?php

namespace App\Support;

use App\Models\AttendanceKiosk;

/**
 * Token QR dinamis kios: HMAC-SHA256(secret kios, "kiosk_id|nomor jendela waktu").
 * Jendela sekarang dan satu jendela sebelumnya diterima (toleransi jam & waktu memindai).
 */
class KioskToken
{
    public const MIN_TTL = 15;

    public const MAX_TTL = 120;

    /** Durasi satu jendela token (detik), dari Pengaturan Sekolah */
    public static function ttl(): int
    {
        return max(self::MIN_TTL, min(self::MAX_TTL, (int) setting('staff_qr_ttl', 30)));
    }

    public static function windowAt(int $timestamp): int
    {
        return intdiv($timestamp, self::ttl());
    }

    public static function make(AttendanceKiosk $kiosk, int $window): string
    {
        return substr(hash_hmac('sha256', $kiosk->id.'|'.$window, (string) $kiosk->secret), 0, 32);
    }

    /**
     * Token jendela sekarang untuk ditampilkan di layar kios.
     *
     * @return array{token: string, expires_in: int, ttl: int}
     */
    public static function current(AttendanceKiosk $kiosk): array
    {
        $now = now()->getTimestamp();
        $ttl = self::ttl();
        $window = intdiv($now, $ttl);

        return [
            'token' => self::make($kiosk, $window),
            'expires_in' => ($window + 1) * $ttl - $now,
            'ttl' => $ttl,
        ];
    }

    public static function verify(AttendanceKiosk $kiosk, ?string $token): bool
    {
        if (! is_string($token) || strlen($token) !== 32) {
            return false;
        }

        $window = self::windowAt(now()->getTimestamp());

        foreach ([$window, $window - 1] as $candidate) {
            if (hash_equals(self::make($kiosk, $candidate), $token)) {
                return true;
            }
        }

        return false;
    }
}
