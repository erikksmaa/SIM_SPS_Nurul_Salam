<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Cadangan data: dump SQL seluruh tabel + berkas unggahan (privat & publik) dalam satu ZIP.
 * Tidak bergantung pada mysqldump sehingga berjalan di hosting biasa.
 */
class BackupService
{
    public const DIRECTORY = 'backups';

    /** @return string path relatif pada disk "local" */
    public function create(bool $includeFiles = true): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip belum aktif.');
        }

        Storage::disk('local')->makeDirectory(self::DIRECTORY);
        $name = self::DIRECTORY.'/cadangan-'.now()->format('Ymd-His').'.zip';
        $zipPath = Storage::disk('local')->path($name);
        $sqlPath = tempnam(sys_get_temp_dir(), 'sps-sql');

        $this->dumpDatabase($sqlPath);

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat berkas cadangan.');
        }
        $zip->addFile($sqlPath, 'database.sql');

        if ($includeFiles) {
            $this->addDirectory($zip, storage_path('app/private'), 'berkas/private', [self::DIRECTORY, 'livewire-tmp']);
            $this->addDirectory($zip, storage_path('app/public'), 'berkas/public');
        }

        $zip->setArchiveComment('Cadangan '.config('app.name').' '.now()->toDateTimeString());
        $zip->close();
        @unlink($sqlPath);

        return $name;
    }

    /** Hapus cadangan lama, sisakan $keep terbaru */
    public function prune(int $keep): int
    {
        $old = $this->list()->slice(max(1, $keep));
        $old->each(fn ($b) => Storage::disk('local')->delete($b['path']));

        return $old->count();
    }

    /** @return Collection<int, array{path: string, name: string, size: int, created_at: Carbon}> */
    public function list(): Collection
    {
        return collect(Storage::disk('local')->files(self::DIRECTORY))
            ->filter(fn ($f) => str_ends_with($f, '.zip'))
            ->map(fn ($f) => [
                'path' => $f,
                'name' => basename($f),
                'size' => Storage::disk('local')->size($f),
                'created_at' => Carbon::createFromTimestamp(Storage::disk('local')->lastModified($f))->timezone(config('app.timezone')),
            ])
            ->sortByDesc('created_at')
            ->values();
    }

    protected function dumpDatabase(string $file): void
    {
        $out = fopen($file, 'w');
        $pdo = DB::connection()->getPdo();
        $driver = DB::connection()->getDriverName();

        fwrite($out, '-- Cadangan '.config('app.name').' · '.now()->toDateTimeString()."\n");
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            fwrite($out, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
        }

        // Hanya tabel milik database aplikasi (server MySQL bisa berisi database lain)
        $database = DB::connection()->getDatabaseName();
        $tables = collect(Schema::getTables())
            ->filter(fn ($t) => empty($t['schema']) || $t['schema'] === $database || $driver === 'sqlite');

        foreach ($tables as $table) {
            $name = $table['name'];

            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $create = (array) DB::selectOne('SHOW CREATE TABLE `'.$name.'`');
                fwrite($out, "DROP TABLE IF EXISTS `{$name}`;\n".array_values($create)[1].";\n\n");
            }

            $columns = null;
            foreach (DB::table($name)->cursor() as $row) {
                $row = (array) $row;
                $columns ??= '(`'.implode('`, `', array_keys($row)).'`)';
                $values = array_map(fn ($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? $v : $pdo->quote((string) $v)), $row);
                fwrite($out, "INSERT INTO `{$name}` {$columns} VALUES (".implode(', ', $values).");\n");
            }
            fwrite($out, "\n");
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            fwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
        }
        fclose($out);
    }

    protected function addDirectory(ZipArchive $zip, string $directory, string $prefix, array $exclude = []): void
    {
        if (! is_dir($directory)) {
            return;
        }

        foreach (File::allFiles($directory) as $file) {
            $relative = str_replace('\\', '/', $file->getRelativePathname());
            if (collect($exclude)->contains(fn ($e) => str_starts_with($relative, $e.'/')) || $file->getFilename() === '.gitignore') {
                continue;
            }
            $zip->addFile($file->getPathname(), $prefix.'/'.$relative);
        }
    }
}
