<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PpdbPeriod extends Model
{
    use FlushesPublicCache, LogsActivity;

    protected $guarded = ['id'];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function registrations(): HasMany
    {
        return $this->hasMany(PpdbRegistration::class);
    }

    /** Periode yang sedang dibuka (tampil otomatis di website publik) */
    public static function open(): ?self
    {
        return static::where('is_active', true)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
            ->latest('start_date')
            ->first();
    }

    public function getIsOpenAttribute(): bool
    {
        return $this->is_active && today()->between($this->start_date, $this->end_date);
    }

    public function getRemainingQuotaAttribute(): int
    {
        $taken = $this->registrations()->whereIn('status', ['accepted', 'reenrolled', 'converted'])->count();

        return max(0, $this->quota - $taken);
    }

    public function activityLabel(): string
    {
        return 'Periode PPDB: '.$this->name;
    }
}
