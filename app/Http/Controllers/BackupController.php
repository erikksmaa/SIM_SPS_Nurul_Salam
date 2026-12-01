<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Services\BackupService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** Unduh berkas cadangan (hanya administrator) */
class BackupController extends Controller
{
    public function download(string $name)
    {
        Gate::authorize('cadangan.kelola');

        $path = BackupService::DIRECTORY.'/'.basename($name);
        abort_unless(str_ends_with($path, '.zip') && Storage::disk('local')->exists($path), 404);

        ActivityLog::record('created', null, ['path' => $path], 'Mengunduh cadangan '.basename($path));

        return Storage::disk('local')->download($path);
    }
}
