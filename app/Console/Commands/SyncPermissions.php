<?php

namespace App\Console\Commands;

use App\Services\AccessSyncService;
use Illuminate\Console\Command;

class SyncPermissions extends Command
{
    protected $signature = 'hak-akses:sinkron';

    protected $description = 'Menyelaraskan peran bawaan & izin dengan config/hak_akses.php (izin baru diberikan ke peran bawaan sesuai daftar)';

    public function handle(AccessSyncService $sync): int
    {
        $result = $sync->sync();

        $this->info(count($result['created']) ? 'Izin baru: '.implode(', ', $result['created']) : 'Tidak ada izin baru.');

        if ($result['orphaned']) {
            $this->warn('Izin di database yang tidak ada lagi di config (tidak dihapus otomatis): '.implode(', ', $result['orphaned']));
        }

        return self::SUCCESS;
    }
}
