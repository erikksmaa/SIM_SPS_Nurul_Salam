<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\LogsActivity;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Prestasi sekolah, guru, atau anak untuk halaman Profil & beranda. */
class Achievement extends Model
{
    use FlushesPublicCache, HasFactory, LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['is_published' => 'boolean', 'year' => 'integer'];

    public const LEVELS = [
        'sekolah' => 'Tingkat Sekolah',
        'kecamatan' => 'Tingkat Kecamatan',
        'kabupaten' => 'Tingkat Kabupaten/Kota',
        'provinsi' => 'Tingkat Provinsi',
        'nasional' => 'Tingkat Nasional',
        'internasional' => 'Tingkat Internasional',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo ? Storage::url($this->photo) : null;
    }

    public function getPhotoThumbUrlAttribute(): ?string
    {
        return MediaService::thumbUrl($this->photo);
    }

    public function getLevelLabelAttribute(): string
    {
        return self::LEVELS[$this->level] ?? $this->level;
    }

    public function activityLabel(): string
    {
        return 'Prestasi: '.$this->title;
    }
}
