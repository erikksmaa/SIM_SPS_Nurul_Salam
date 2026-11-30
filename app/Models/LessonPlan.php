<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Perencanaan pembelajaran: RPPM (mingguan) dan RPPH (harian) yang ditinjau kepala sekolah. */
class LessonPlan extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'reviewed_at' => 'datetime',
        'indicator_ids' => 'array',
        'is_template' => 'boolean',
    ];

    public const TYPES = ['rppm' => 'RPPM (mingguan)', 'rpph' => 'RPPH (harian)'];

    public const STATUSES = [
        'draft' => ['Draf', 'slate'],
        'submitted' => ['Menunggu tinjauan', 'amber'],
        'revision' => ['Perlu revisi', 'rose'],
        'approved' => ['Disetujui', 'emerald'],
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function dailyPlans(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('start_date');
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function indicators()
    {
        return DevelopmentIndicator::with('aspect')->whereIn('id', $this->indicator_ids ?: [])->get();
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'revision'], true);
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
        return strtoupper($this->type).': '.$this->theme.($this->sub_theme ? ' — '.$this->sub_theme : '');
    }
}
