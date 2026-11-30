<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Services\BackupService;
use App\Support\Notifier;
use Illuminate\Console\Command;
use Throwable;

class BackupData extends Command
{
    protected $signature = 'sps:backup {--tanpa-berkas : Hanya database, tanpa berkas unggahan}';

    protected $description = 'Membuat cadangan database & berkas unggahan, lalu menghapus cadangan lama';

    public function handle(BackupService $backups): int
    {
        try {
            $path = $backups->create(! $this->option('tanpa-berkas'));
        } catch (Throwable $e) {
            report($e);
            Notifier::roles(['admin'], 'Cadangan otomatis gagal', $e->getMessage(), route('admin.backups'), 'triangle-alert');
            $this->error('Gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        $removed = $backups->prune((int) setting('backup_keep', 14));
        ActivityLog::record('created', null, ['path' => $path], 'Membuat cadangan data '.basename($path));

        $this->info('Cadangan dibuat: '.$path.($removed ? " ({$removed} cadangan lama dihapus)" : ''));

        return self::SUCCESS;
    }
}
