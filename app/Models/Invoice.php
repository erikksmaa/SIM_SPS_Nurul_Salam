<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['due_date' => 'date'];

    public const STATUSES = [
        'unpaid' => ['Belum Bayar', 'rose'],
        'partial' => ['Sebagian', 'amber'],
        'paid' => ['Lunas', 'emerald'],
        'cancelled' => ['Dibatalkan', 'slate'],
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(PpdbRegistration::class, 'ppdb_registration_id');
    }

    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    public function getTotalAttribute(): int
    {
        return max(0, $this->amount - $this->discount);
    }

    public function getRemainingAttribute(): int
    {
        return max(0, $this->total - $this->paid_amount);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->due_date && $this->due_date->isPast() && in_array($this->status, ['unpaid', 'partial']);
    }

    public function getPayerNameAttribute(): string
    {
        return $this->student?->name ?? $this->registration?->child_name ?? '-';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? 'slate';
    }

    /** Hitung ulang total terbayar dari pembayaran terverifikasi */
    public function recalculate(): void
    {
        $paid = (int) $this->payments()->where('status', 'verified')->sum('amount');

        $this->paid_amount = $paid;

        if ($this->status !== 'cancelled') {
            $this->status = match (true) {
                $paid >= $this->total => 'paid',
                $paid > 0 => 'partial',
                default => 'unpaid',
            };
        }

        $this->save();
    }

    public function scopeOutstanding($query)
    {
        return $query->whereIn('status', ['unpaid', 'partial']);
    }

    public function activityLabel(): string
    {
        return 'Tagihan '.$this->number;
    }
}
