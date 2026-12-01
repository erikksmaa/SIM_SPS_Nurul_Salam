<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class DailyActivity extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['date' => 'date', 'is_published' => 'boolean'];

    public const CATEGORIES = [
        'bermain' => ['Bermain', 'amber'],
        'eksplorasi' => ['Eksplorasi', 'sky'],
        'seni' => ['Seni & Kreativitas', 'pink'],
        'motorik' => ['Motorik', 'orange'],
        'karakter' => ['Karakter', 'violet'],
        'keagamaan' => ['Keagamaan', 'emerald'],
        'bahasa' => ['Bahasa & Literasi', 'teal'],
    ];

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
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

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category][0] ?? $this->category;
    }

    public function getCategoryColorAttribute(): string
    {
        return self::CATEGORIES[$this->category][1] ?? 'slate';
    }

    public function activityLabel(): string
    {
        return 'Kegiatan: '.$this->title;
    }
}
