<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicYear extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public static function current(): ?self
    {
        return static::where('is_active', true)->latest('start_date')->first();
    }

    public function getLabelAttribute(): string
    {
        return $this->name.' — Semester '.($this->semester == 1 ? 'Ganjil' : 'Genap');
    }

    public function activate(): void
    {
        static::query()->update(['is_active' => false]);
        $this->update(['is_active' => true]);
    }
}
