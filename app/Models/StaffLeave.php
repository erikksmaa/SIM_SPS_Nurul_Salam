<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffLeave extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'approved_at' => 'datetime'];

    public const TYPES = ['izin' => 'Izin', 'sakit' => 'Sakit', 'cuti' => 'Cuti'];

    public const STATUSES = [
        'pending' => ['Menunggu', 'amber'],
        'approved' => ['Disetujui', 'emerald'],
        'rejected' => ['Ditolak', 'rose'],
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function substitute(): BelongsTo
    {
        return $this->belongsTo(User::class, 'substitute_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getDaysAttribute(): int
    {
        return $this->start_date->diffInDays($this->end_date) + 1;
    }

    public function activityLabel(): string
    {
        return 'Pengajuan '.$this->type.' '.$this->user?->name;
    }
}
