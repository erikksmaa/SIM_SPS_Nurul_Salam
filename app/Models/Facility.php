<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\LogsActivity;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Sarana & fasilitas sekolah untuk halaman Profil website. */
class Facility extends Model
{
    use FlushesPublicCache, HasFactory, LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['is_published' => 'boolean', 'units' => 'integer'];

    /** Kelompok: label & ikon cadangan */
    public const GROUPS = [
        'fasilitas' => ['Fasilitas', 'blocks'],
        'prasarana' => ['Prasarana', 'building-2'],
        'sarana' => ['Sarana', 'shapes'],
    ];

    public const CONDITIONS = [
        'baik' => 'Baik',
        'rusak_ringan' => 'Rusak ringan',
        'rusak_berat' => 'Rusak berat',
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

    public function getConditionLabelAttribute(): string
    {
        return self::CONDITIONS[$this->condition] ?? $this->condition;
    }

    public function activityLabel(): string
    {
        return 'Fasilitas: '.$this->name;
    }
}
