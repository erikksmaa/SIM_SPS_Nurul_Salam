<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Observation extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['observed_at' => 'date', 'in_portfolio' => 'boolean'];

    /** Skala capaian perkembangan PAUD (tanpa peringkat antaranak) */
    public const LEVELS = [
        'BB' => ['Belum Berkembang', 'rose', 1],
        'MB' => ['Mulai Berkembang', 'amber', 2],
        'BSH' => ['Berkembang Sesuai Harapan', 'sky', 3],
        'BSB' => ['Berkembang Sangat Baik', 'emerald', 4],
    ];

    public const TYPES = [
        'anekdot' => 'Catatan Anekdot',
        'checklist' => 'Checklist',
        'hasil_karya' => 'Hasil Karya',
        'catatan' => 'Catatan Guru',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function aspect(): BelongsTo
    {
        return $this->belongsTo(DevelopmentAspect::class, 'development_aspect_id');
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(DevelopmentIndicator::class, 'development_indicator_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo ? Storage::url($this->photo) : null;
    }

    /** Versi kecil (thumbnail) untuk daftar & avatar; jatuh ke berkas utama bila belum ada. */
    public function getPhotoThumbUrlAttribute(): ?string
    {
        return MediaService::thumbUrl($this->photo);
    }

    public function getLevelLabelAttribute(): string
    {
        return self::LEVELS[$this->level][0] ?? $this->level;
    }

    public function getLevelColorAttribute(): string
    {
        return self::LEVELS[$this->level][1] ?? 'slate';
    }

    public function activityLabel(): string
    {
        return 'Observasi '.$this->student?->name;
    }
}
