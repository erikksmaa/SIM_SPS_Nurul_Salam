<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['date' => 'date', 'is_late' => 'boolean'];

    public const STATUSES = [
        'H' => ['Hadir', 'emerald'],
        'S' => ['Sakit', 'amber'],
        'I' => ['Izin', 'sky'],
        'A' => ['Alpa', 'rose'],
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }
}
