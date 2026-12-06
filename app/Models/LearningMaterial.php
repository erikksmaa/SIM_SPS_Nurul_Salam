<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Materi pembelajaran per kelas (ATP, modul ajar, RPP, media, video).
 * Visibilitas: publik (website), wali (portal orang tua kelas tsb), internal (hanya pegawai). Bawaan: internal.
 */
class LearningMaterial extends Model
{
    use FlushesPublicCache, HasFactory, LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['semester' => 'integer'];

    public const TYPES = [
        'atp' => ['ATP', 'list-checks'],
        'modul' => ['Modul ajar', 'book-open'],
        'rpp' => ['RPP', 'clipboard-list'],
        'media' => ['Media', 'images'],
        'video' => ['Video', 'circle-play'],
    ];

    public const VISIBILITIES = [
        'publik' => 'Publik (website)',
        'wali' => 'Wali kelas ini (portal orang tua)',
        'internal' => 'Internal (hanya pegawai)',
    ];

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('visibility', 'publik');
    }

    /** Boleh dibuka: publik untuk semua; wali untuk orang tua anak di kelompok itu; semuanya untuk pegawai. */
    public function isAccessibleBy(?User $user): bool
    {
        if ($this->visibility === 'publik') {
            return true;
        }
        if (! $user) {
            return false;
        }
        if ($user->isStaff()) {
            return true;
        }

        return $this->visibility === 'wali' && $user->isParent()
            && $user->children()->where('class_group_id', $this->class_group_id)->where('status', 'aktif')->exists();
    }

    /** ID video YouTube dari tautan (youtu.be/…, watch?v=…, embed/…, shorts/…). */
    public function getYoutubeIdAttribute(): ?string
    {
        return $this->video_url && preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([\w-]{11})~', $this->video_url, $m) ? $m[1] : null;
    }

    public function getIsPdfAttribute(): bool
    {
        return (bool) $this->file_name && str_ends_with(strtolower($this->file_name), '.pdf');
    }

    public function activityLabel(): string
    {
        return 'Materi: '.$this->title;
    }
}
