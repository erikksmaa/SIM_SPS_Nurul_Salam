<?php

namespace App\Services;

use Closure;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pengolah media unggahan.
 *
 * Gambar dibaca, diputar sesuai orientasi kamera, diperkecil, lalu disimpan ulang sebagai WebP
 * (beserta thumbnail "-thumb.webp" di sebelahnya). Karena disimpan ulang dari piksel, semua
 * metadata — EXIF, lokasi GPS, merek kamera — ikut terbuang. PDF disimpan apa adanya; GIF
 * disimpan apa adanya agar animasinya tidak hilang (thumbnail dibuat dari bingkai pertama).
 */
class MediaService
{
    /**
     * Preset ukuran: sisi terpanjang (px), kualitas WebP, dan sisi terpanjang thumbnail (null = tanpa thumbnail).
     *
     * @var array<string, array{max: int, quality: int, thumb: int|null}>
     */
    public const PRESETS = [
        'photo' => ['max' => 1920, 'quality' => 80, 'thumb' => 480],
        'profile' => ['max' => 800, 'quality' => 82, 'thumb' => 160],
        'logo' => ['max' => 512, 'quality' => 90, 'thumb' => null],
        'document' => ['max' => 2400, 'quality' => 86, 'thumb' => 480],
    ];

    /** Batas jumlah piksel agar pemrosesan tidak menghabiskan memori server. */
    public const MAX_PIXELS = 30_000_000;

    private const PROCESSABLE = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_BMP, IMAGETYPE_AVIF];

    /**
     * Simpan berkas unggahan. Gambar diproses menjadi WebP; berkas lain disimpan apa adanya.
     *
     * @param  string  $field  nama kolom formulir untuk pesan galat bila gambar tidak bisa diproses
     *
     * @throws ValidationException
     */
    public function store(UploadedFile $file, string $directory, string $disk = 'public', string $preset = 'photo', string $field = 'file'): string
    {
        $type = $this->imageType($file->getRealPath());

        if ($type === IMAGETYPE_GIF) {
            $path = $file->store($directory, $disk);
            $this->writeThumbnail($path, $disk, $preset);

            return $path;
        }

        if ($type === null) {
            return $file->store($directory, $disk);
        }

        $image = $this->load($file->getRealPath(), $type)
            ?? throw ValidationException::withMessages([$field => 'Gambar tidak dapat diproses. Coba simpan ulang sebagai JPG atau PNG.']);

        $path = trim($directory, '/').'/'.Str::random(40).'.webp';
        $this->save($image, $path, $disk, $preset);

        return $path;
    }

    /**
     * Ubah gambar yang sudah tersimpan (unggahan lama) menjadi WebP + thumbnail.
     * Mengembalikan path baru, atau null bila bukan gambar yang bisa diproses / sudah WebP.
     */
    public function optimize(string $path, string $disk = 'public', string $preset = 'photo'): ?string
    {
        $storage = Storage::disk($disk);
        if (str_ends_with($path, '.webp') || ! $storage->exists($path)) {
            return null;
        }

        $absolute = $storage->path($path);
        $type = $this->imageType($absolute);
        if ($type === null || $type === IMAGETYPE_GIF || ! ($image = $this->load($absolute, $type))) {
            return null;
        }

        $newPath = preg_replace('/\.[^.\/]+$/', '', $path).'.webp';
        $this->save($image, $newPath, $disk, $preset);
        $storage->delete($path);

        return $newPath;
    }

    /** Hapus berkas beserta thumbnail-nya. */
    public function delete(?string $path, string $disk = 'public'): void
    {
        if (blank($path)) {
            return;
        }

        Storage::disk($disk)->delete([$path, self::thumbPath($path)]);
    }

    /** Path thumbnail untuk sebuah berkas: foto.webp → foto-thumb.webp. */
    public static function thumbPath(string $path): string
    {
        return preg_replace('/\.[^.\/]+$/', '', $path).'-thumb.webp';
    }

    /** URL thumbnail di disk publik; bila thumbnail belum ada, URL berkas utama. */
    public static function thumbUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        $thumb = self::thumbPath($path);

        return Storage::disk('public')->url(Storage::disk('public')->exists($thumb) ? $thumb : $path);
    }

    /**
     * Aturan validasi tambahan untuk unggahan gambar: berkas harus bisa dibaca dan tidak melebihi batas piksel.
     *
     * @return Closure(string, mixed, Closure): void
     */
    public static function rule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! $value instanceof UploadedFile || ! str_starts_with((string) $value->getMimeType(), 'image/')) {
                return;
            }

            $size = @getimagesize($value->getRealPath());
            if ($size === false) {
                $fail('Gambar tidak dapat dibaca. Coba simpan ulang sebagai JPG atau PNG.');
            } elseif ($size[0] * $size[1] > self::MAX_PIXELS) {
                $fail('Resolusi gambar terlalu besar (maksimal '.(self::MAX_PIXELS / 1_000_000).' megapiksel). Perkecil gambar lalu unggah lagi.');
            }
        };
    }

    private function imageType(string $absolutePath): ?int
    {
        $size = @getimagesize($absolutePath);
        if ($size === false) {
            return null;
        }

        return in_array($size[2], [...self::PROCESSABLE, IMAGETYPE_GIF], true) ? $size[2] : null;
    }

    private function load(string $absolutePath, int $type): ?GdImage
    {
        $size = @getimagesize($absolutePath);
        if ($size === false || $size[0] * $size[1] > self::MAX_PIXELS) {
            return null;
        }

        $this->ensureMemory($size[0] * $size[1]);

        try {
            $image = @imagecreatefromstring((string) file_get_contents($absolutePath));
        } catch (\Throwable $e) {
            Log::warning('Gambar gagal dibaca', ['error' => $e->getMessage()]);

            return null;
        }

        if (! $image instanceof GdImage) {
            return null;
        }

        return $type === IMAGETYPE_JPEG ? $this->orient($image, $absolutePath) : $image;
    }

    /** Putar/balik gambar JPEG sesuai tag Orientation dari kamera (tag itu sendiri ikut terbuang saat disimpan ulang). */
    private function orient(GdImage $image, string $absolutePath): GdImage
    {
        $orientation = function_exists('exif_read_data') ? (int) (@exif_read_data($absolutePath)['Orientation'] ?? 1) : 1;

        // Sudut putar berlawanan arah jarum jam (konvensi GD); orientasi cermin (2, 4, 5, 7) diputar dulu lalu dibalik
        $angle = match ($orientation) {
            3, 4 => 180,
            5, 6 => -90,
            7, 8 => 90,
            default => 0,
        };

        if ($angle !== 0 && ($rotated = imagerotate($image, $angle, 0)) instanceof GdImage) {
            $image = $rotated;
        }

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }

    private function save(GdImage $image, string $path, string $disk, string $preset): void
    {
        $config = self::PRESETS[$preset] ?? self::PRESETS['photo'];

        Storage::disk($disk)->put($path, $this->encode($this->resize($image, $config['max']), $config['quality']));

        if ($config['thumb']) {
            Storage::disk($disk)->put(self::thumbPath($path), $this->encode($this->resize($image, $config['thumb']), 76));
        }
    }

    private function writeThumbnail(string $path, string $disk, string $preset): void
    {
        $thumb = self::PRESETS[$preset]['thumb'] ?? null;
        $absolute = Storage::disk($disk)->path($path);

        if ($thumb && ($image = @imagecreatefromgif($absolute)) instanceof GdImage) {
            Storage::disk($disk)->put(self::thumbPath($path), $this->encode($this->resize($image, $thumb), 76));
        }
    }

    /** Perkecil agar sisi terpanjang ≤ $max (tidak pernah memperbesar), transparansi tetap terjaga. */
    private function resize(GdImage $image, int $max): GdImage
    {
        [$width, $height] = [imagesx($image), imagesy($image)];
        $scale = min(1, $max / max($width, $height));
        [$newWidth, $newHeight] = [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $canvas;
    }

    private function encode(GdImage $image, int $quality): string
    {
        ob_start();
        imagewebp($image, null, $quality);

        return (string) ob_get_clean();
    }

    /** Naikkan batas memori sementara bila gambar besar butuh lebih dari batas server. */
    private function ensureMemory(int $pixels): void
    {
        $needed = $pixels * 5 * 2 + 64 * 1024 * 1024;
        $limit = ini_get('memory_limit');
        if ($limit === '-1') {
            return;
        }

        $current = (int) $limit * match (strtoupper(substr($limit, -1))) {
            'G' => 1024 ** 3,
            'M' => 1024 ** 2,
            'K' => 1024,
            default => 1,
        };

        if ($current < $needed) {
            @ini_set('memory_limit', (string) (int) ceil($needed / 1024 / 1024).'M');
        }
    }
}
