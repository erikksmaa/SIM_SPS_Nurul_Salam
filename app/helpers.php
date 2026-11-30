<?php

use App\Models\Setting;
use Illuminate\Support\Carbon;

/*
|--------------------------------------------------------------------------
| Helper global
|--------------------------------------------------------------------------
| File ini dimuat oleh AppServiceProvider sehingga fungsi-fungsi di bawah
| dapat dipakai di seluruh aplikasi (controller, Livewire, maupun Blade).
*/

if (! function_exists('rupiah')) {
    function rupiah(int|float|string|null $amount, bool $prefix = true): string
    {
        $formatted = number_format((float) $amount, 0, ',', '.');

        return $prefix ? 'Rp '.$formatted : $formatted;
    }
}

if (! function_exists('tanggal')) {
    /** Format tanggal Indonesia, contoh: 29 November 2026 */
    function tanggal($date, string $format = 'd F Y'): string
    {
        if (blank($date)) {
            return '-';
        }

        return Carbon::parse($date)->translatedFormat($format);
    }
}

if (! function_exists('setting')) {
    /** Ambil pengaturan sekolah (disimpan di tabel settings, di-cache). */
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('umur')) {
    /** Usia anak dalam format "4 th 3 bln" */
    function umur($birthDate, $at = null): string
    {
        if (blank($birthDate)) {
            return '-';
        }

        $diff = Carbon::parse($birthDate)->diff($at ? Carbon::parse($at) : now());

        return $diff->y.' th '.$diff->m.' bln';
    }
}

if (! function_exists('initials')) {
    function initials(?string $name): string
    {
        $words = collect(explode(' ', trim((string) $name)))->filter()->take(2);

        return strtoupper($words->map(fn ($w) => mb_substr($w, 0, 1))->implode('')) ?: '?';
    }
}
