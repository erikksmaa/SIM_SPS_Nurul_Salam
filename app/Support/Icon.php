<?php

namespace App\Support;

/**
 * Memuat ikon Lucide (lucide.dev, lisensi ISC) dari resources/svg/icons.
 * Ikon di-cache per request agar file tidak dibaca berulang.
 */
class Icon
{
    protected static array $cache = [];

    public static function svg(string $name, string $attributes = ''): string
    {
        if (! isset(static::$cache[$name])) {
            $path = resource_path("svg/icons/{$name}.svg");
            $svg = is_file($path) ? file_get_contents($path) : file_get_contents(resource_path('svg/icons/circle.svg'));
            $svg = preg_replace('/<!--.*?-->/s', '', $svg);
            // Hapus width/height/class hanya pada tag <svg> pembuka (bukan pada <rect> di dalamnya)
            $svg = preg_replace_callback('/<svg\b[^>]*>/', fn ($m) => preg_replace('/\s(width|height|class)="[^"]*"/', '', $m[0]), $svg, 1);
            static::$cache[$name] = trim($svg);
        }

        $svg = static::$cache[$name];
        $pos = strpos($svg, '<svg');

        return $pos === false ? $svg : substr_replace($svg, '<svg '.$attributes, $pos, 4);
    }
}
