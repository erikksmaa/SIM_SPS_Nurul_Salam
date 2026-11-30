<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['properties' => 'array'];

    public const ACTION_LABELS = [
        'created' => 'Menambah',
        'updated' => 'Mengubah',
        'deleted' => 'Menghapus',
        'login' => 'Masuk',
        'logout' => 'Keluar',
        'approved' => 'Menyetujui',
        'rejected' => 'Menolak',
        'verified' => 'Memverifikasi',
        'published' => 'Menerbitkan',
        'corrected' => 'Mengoreksi',
        'issued' => 'Menerbitkan',
        'revoked' => 'Mencabut',
        'activated' => 'Mengaktifkan',
    ];

    public static function record(string $action, ?Model $subject = null, array $properties = [], ?string $description = null): void
    {
        static::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => $description ?? (self::ACTION_LABELS[$action] ?? ucfirst($action)).' '.
                ($subject && method_exists($subject, 'activityLabel') ? $subject->activityLabel() : ''),
            'properties' => $properties ?: null,
            'ip_address' => request()?->ip(),
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
