<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Toasts;
use App\Models\ActivityLog;
use App\Services\BackupService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

/** Cadangan data: daftar, buat manual, unduh, hapus. Cadangan otomatis berjalan tiap malam. */
#[Layout('components.layouts.app')]
#[Title('Cadangan Data')]
class Backups extends Component
{
    use Toasts;

    public function backupNow(BackupService $backups): void
    {
        Gate::authorize('cadangan.kelola');

        try {
            $path = $backups->create();
        } catch (Throwable $e) {
            report($e);
            $this->toast('Gagal membuat cadangan: '.$e->getMessage(), 'error');

            return;
        }

        $backups->prune((int) setting('backup_keep', 14));
        ActivityLog::record('created', null, ['path' => $path], 'Membuat cadangan data '.basename($path));
        $this->toast('Cadangan dibuat: '.basename($path));
    }

    public function delete(string $name): void
    {
        Gate::authorize('cadangan.kelola');
        $path = BackupService::DIRECTORY.'/'.basename($name);
        abort_unless(Storage::disk('local')->exists($path), 404);

        Storage::disk('local')->delete($path);
        ActivityLog::record('deleted', null, ['path' => $path], 'Menghapus cadangan '.basename($path));
        $this->toast('Cadangan dihapus.');
    }

    public function render(BackupService $backups)
    {
        $list = $backups->list();

        return view('livewire.admin.backups', [
            'backups' => $list,
            'totalSize' => $list->sum('size'),
            'keep' => (int) setting('backup_keep', 14),
            'lastRun' => $list->first()['created_at'] ?? null,
        ]);
    }
}
