<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassGroup extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function students(): HasMany
    {
        return $this->hasMany(Student::class)->where('status', 'aktif');
    }

    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'homeroom_teacher_id');
    }

    public function assistantTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assistant_teacher_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(DailyActivity::class);
    }

    public function getAgeRangeAttribute(): string
    {
        return $this->age_min && $this->age_max ? "{$this->age_min}–{$this->age_max} tahun" : '-';
    }

    /** Jumlah guru aktif pada kelompok, untuk menghitung rasio guru : anak */
    public function getTeacherCountAttribute(): int
    {
        return collect([$this->homeroom_teacher_id, $this->assistant_teacher_id])->filter()->count();
    }

    public function isTaughtBy(User $user): bool
    {
        return in_array($user->id, [$this->homeroom_teacher_id, $this->assistant_teacher_id], true);
    }

    public function activityLabel(): string
    {
        return 'Kelompok: '.$this->name;
    }
}
