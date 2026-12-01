<?php

namespace App\Support;

use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Pratinjau aman untuk berkas yang baru dipilih di form Livewire.
 *
 * `TemporaryUploadedFile::temporaryUrl()` melempar galat untuk jenis yang tidak bisa
 * dipratinjau (mis. foto HEIC dari iPhone, PDF) — dan itu terjadi saat render, sebelum
 * validasi sempat menampilkan pesan. Helper ini mengembalikan null untuk berkas seperti
 * itu sehingga form tetap tampil dan validasi yang memberi tahu pengguna.
 */
class UploadPreview
{
    /**
     * Format gambar yang bisa ditampilkan semua browser. Aturan `image` Laravel 13 juga menerima
     * HEIC/HEIF, padahal Chrome/Firefox tidak bisa menampilkannya — pakai ini untuk foto yang
     * akan ditampilkan: 'image|mimes:'.UploadPreview::BROWSER_IMAGE_MIMES
     */
    public const BROWSER_IMAGE_MIMES = 'jpg,jpeg,png,gif,bmp,webp,avif';

    /**
     * URL pratinjau bila berkas adalah gambar yang bisa dipratinjau; selain itu null.
     */
    public static function url(mixed $file): ?string
    {
        if (! $file instanceof TemporaryUploadedFile || ! $file->isPreviewable()) {
            return null;
        }

        if (! str_starts_with((string) $file->getMimeType(), 'image/')) {
            return null;
        }

        return $file->temporaryUrl();
    }

    /**
     * Nama asli berkas yang dipilih, untuk ditampilkan saat pratinjau tidak tersedia.
     */
    public static function name(mixed $file): ?string
    {
        return $file instanceof TemporaryUploadedFile ? $file->getClientOriginalName() : null;
    }
}
