<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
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
}
