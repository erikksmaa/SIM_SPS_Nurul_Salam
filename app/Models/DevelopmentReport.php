<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DevelopmentReport extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = [
        'narratives' => 'array',
        'summary' => 'array',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    public const STATUSES = [
        'draft' => ['Draf', 'slate'],
        'submitted' => ['Menunggu Pengesahan', 'amber'],
        'revision' => ['Perlu Revisi', 'orange'],
        'approved' => ['Disahkan', 'sky'],
        'published' => ['Terbit ke Wali', 'emerald'],
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Laporan yang sudah disahkan dikunci dari perubahan */
    public function getIsLockedAttribute(): bool
    {
        return in_array($this->status, ['submitted', 'approved', 'published'], true);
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
        return 'Laporan perkembangan '.$this->student?->name;
    }
}
