<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassGroup extends Model
{
    use FlushesPublicCache, LogsActivity;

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

    public function materials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class);
    }

    /** Kode singkat untuk panel kelas di website: "Kelompok Bermain" → KB, "Kelompok A" → A. */
    public function getShortCodeAttribute(): string
    {
        $rest = trim(preg_replace('/^kelompok\s*/i', '', $this->name));
        $words = preg_split('/\s+/', $rest === '' ? $this->name : $rest);

        return count($words) === 1 && mb_strlen($words[0]) <= 2
            ? mb_strtoupper($words[0])
            : ($rest === $this->name ? '' : 'K').collect($words)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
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
