<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\LogsActivity;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Katalog kegiatan rutin anak (harian–tahunan) untuk halaman Akademik › Kegiatan anak. Terpisah dari jurnal guru. */
class SchoolProgram extends Model
{
    use FlushesPublicCache, HasFactory, LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['is_published' => 'boolean'];

    /** Frekuensi: label tab & ikon cadangan */
    public const FREQUENCIES = [
        'harian' => ['Kegiatan Harian', 'sun'],
        'mingguan' => ['Kegiatan Mingguan', 'calendar-range'],
        'bulanan' => ['Kegiatan Bulanan', 'calendar-days'],
        'tahunan' => ['Kegiatan Tahunan', 'party-popper'],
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

    public function activityLabel(): string
    {
        return 'Kegiatan rutin: '.$this->title;
    }
}
