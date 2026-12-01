<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\MediaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Mengolah gambar yang diunggah sebelum sistem media ada: ubah ke WebP + thumbnail, buang EXIF,
 * perbarui path di database, lalu hapus berkas asli. Arsip & lampiran surat sengaja tidak disentuh.
 */
class OptimizeMedia extends Command
{
    protected $signature = 'media:optimalkan
        {--uji : Hanya tampilkan berkas yang akan diolah, tanpa mengubah apa pun}
        {--privat : Ikut mengolah gambar di disk privat (bukti transfer, berkas PPDB, lampiran izin, bukti kas, lampiran pesan)}';

    protected $description = 'Mengubah gambar lama menjadi WebP + thumbnail dan membuang metadata EXIF';

    /**
     * Kolom berisi path gambar: [tabel, kolom, disk, preset].
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string}>
     */
    private const PUBLIC_COLUMNS = [
        ['users', 'avatar', 'public', 'profile'],
        ['students', 'photo', 'public', 'profile'],
        ['posts', 'cover', 'public', 'photo'],
        ['daily_activities', 'photo', 'public', 'photo'],
        ['observations', 'photo', 'public', 'photo'],
        ['gallery_photos', 'path', 'public', 'photo'],
    ];

    /**
     * @var list<array{0: string, 1: string, 2: string, 3: string}>
     */
    private const PRIVATE_COLUMNS = [
        ['payments', 'proof_path', 'local', 'document'],
        ['ppdb_documents', 'path', 'local', 'document'],
        ['student_leave_requests', 'attachment', 'local', 'document'],
        ['staff_leaves', 'attachment', 'local', 'document'],
        ['cash_transactions', 'proof_path', 'local', 'document'],
        ['messages', 'attachment', 'local', 'document'],
    ];

    public function handle(MediaService $media): int
    {
        $dryRun = (bool) $this->option('uji');
        $columns = [...self::PUBLIC_COLUMNS, ...($this->option('privat') ? self::PRIVATE_COLUMNS : [])];
        $converted = 0;
        $skipped = 0;

        foreach ($columns as [$table, $column, $disk, $preset]) {
            // Path yang sama bisa dipakai beberapa baris (mis. satu foto observasi untuk beberapa anak)
            $paths = DB::table($table)->whereNotNull($column)->where($column, 'not like', '%.webp')->distinct()->pluck($column);

            foreach ($paths as $path) {
                if (! preg_match('/\.(jpe?g|png|bmp|avif)$/i', $path)) {
                    continue; // PDF, GIF, dan berkas lain disimpan apa adanya
                }

                if ($dryRun) {
                    $this->line("  {$table}.{$column}: {$path}");
                    $converted++;

                    continue;
                }

                $newPath = $media->optimize($path, $disk, $preset);
                if ($newPath === null) {
                    $skipped++;

                    continue;
                }

                DB::table($table)->where($column, $path)->update([$column => $newPath]);
                $converted++;
            }
        }

        $logo = setting('logo');
        if ($logo && preg_match('/\.(jpe?g|png|bmp|avif)$/i', $logo)) {
            if ($dryRun) {
                $this->line("  settings.logo: {$logo}");
                $converted++;
            } elseif ($newLogo = $media->optimize($logo, 'public', 'logo')) {
                Setting::put(['logo' => $newLogo]);
                $converted++;
            }
        }

        $this->info($dryRun
            ? "{$converted} berkas akan diolah (mode uji, tidak ada yang diubah)."
            : "{$converted} gambar diolah menjadi WebP".($skipped ? ", {$skipped} berkas dilewati (tidak bisa dibaca atau berkas hilang)." : '.'));

        return self::SUCCESS;
    }
}
