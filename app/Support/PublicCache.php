<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Cache data halaman publik (beranda, sitemap). Setiap kunci disimpan di bawah nomor versi;
 * model konten yang memakai trait FlushesPublicCache menaikkan versi saat disimpan/dihapus,
 * sehingga perubahan dari back office langsung terlihat tanpa menghapus kunci satu per satu.
 */
class PublicCache
{
    public const VERSION_KEY = 'public-cache.version';

    public static function remember(string $key, Closure $callback, int $minutes = 30): mixed
    {
        return Cache::remember('public-cache.'.self::version().'.'.$key, now()->addMinutes($minutes), $callback);
    }

    public static function version(): int
    {
        return (int) Cache::rememberForever(self::VERSION_KEY, fn () => 1);
    }

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
    }
}
