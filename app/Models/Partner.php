<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\LogsActivity;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Mitra & CSR sekolah. */
class Partner extends Model
{
    use FlushesPublicCache, HasFactory, LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['is_published' => 'boolean'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? Storage::url($this->logo) : null;
    }

    public function getLogoThumbUrlAttribute(): ?string
    {
        return MediaService::thumbUrl($this->logo);
    }

    public function activityLabel(): string
    {
        return 'Mitra: '.$this->name;
    }
}
