<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Pengajuan surat oleh orang tua/wali dari portal. */
class LetterRequest extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    public const STATUSES = [
        'pending' => ['Menunggu', 'amber'],
        'processing' => ['Diproses', 'sky'],
        'done' => ['Selesai', 'emerald'],
        'rejected' => ['Ditolak', 'rose'],
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function letter(): HasOne
    {
        return $this->hasOne(Letter::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return Letter::TYPES[$this->type]['label'] ?? $this->type;
    }

    public function activityLabel(): string
    {
        return 'Pengajuan surat '.$this->type_label;
    }
}
