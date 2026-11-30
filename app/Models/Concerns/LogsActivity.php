<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

/**
 * Pasang trait ini pada model untuk mencatat otomatis setiap
 * penambahan, perubahan, dan penghapusan data ke tabel activity_logs.
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn ($model) => ActivityLog::record('created', $model));

        static::updated(function ($model) {
            $changes = collect($model->getChanges())->except(['updated_at', 'password', 'remember_token']);

            if ($changes->isNotEmpty()) {
                ActivityLog::record('updated', $model, [
                    'old' => collect($model->getOriginal())->only($changes->keys())->toArray(),
                    'new' => $changes->toArray(),
                ]);
            }
        });

        static::deleted(fn ($model) => ActivityLog::record('deleted', $model));
    }

    /** Label yang tampil di log, mis. "Peserta didik: Aisyah". */
    public function activityLabel(): string
    {
        return class_basename($this).' #'.$this->getKey();
    }
}
