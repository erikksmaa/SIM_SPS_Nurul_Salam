<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['paid_at' => 'date', 'verified_at' => 'datetime'];

    public const STATUSES = [
        'pending' => ['Menunggu Verifikasi', 'amber'],
        'verified' => ['Terverifikasi', 'emerald'],
        'rejected' => ['Ditolak', 'rose'],
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getProofUrlAttribute(): ?string
    {
        return $this->proof_path ? route('files.show', ['type' => 'payment', 'id' => $this->id]) : null;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? 'slate';
    }

    public function activityLabel(): string
    {
        return 'Pembayaran '.($this->receipt_number ?? '#'.$this->id);
    }
}
