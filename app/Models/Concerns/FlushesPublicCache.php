<?php

namespace App\Models\Concerns;

use App\Support\PublicCache;

/** Pasang pada model yang tampil di website publik: cache halaman publik dibersihkan setiap data berubah. */
trait FlushesPublicCache
{
    public static function bootFlushesPublicCache(): void
    {
        static::saved(fn () => PublicCache::flush());
        static::deleted(fn () => PublicCache::flush());
    }
}
