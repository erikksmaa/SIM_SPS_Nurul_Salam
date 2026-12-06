<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Event extends Model
{
    use FlushesPublicCache;

    protected $guarded = ['id'];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'is_public' => 'boolean',
        'is_holiday' => 'boolean',
    ];

    public const TYPES = [
        'kegiatan' => ['Kegiatan', 'emerald'],
        'rapat' => ['Rapat', 'sky'],
        'libur' => ['Libur', 'rose'],
        'pertemuan_wali' => ['Pertemuan Wali', 'violet'],
        'pembagian_laporan' => ['Pembagian Laporan', 'amber'],
    ];

    public function scopeUpcoming($query)
    {
        return $query->where('start_at', '>=', today())->orderBy('start_at');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type][0] ?? $this->type;
    }

    public function getTypeColorAttribute(): string
    {
        return self::TYPES[$this->type][1] ?? 'slate';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EventCategory::class, 'event_category_id');
    }
}
