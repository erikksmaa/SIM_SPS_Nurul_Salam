<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class GalleryPhoto extends Model
{
    use FlushesPublicCache;

    protected $guarded = ['id'];

    protected $casts = ['taken_at' => 'date', 'is_published' => 'boolean'];

    public function getUrlAttribute(): ?string
    {
        return $this->path ? Storage::url($this->path) : null;
    }

    /** Versi kecil (thumbnail) untuk daftar & avatar; jatuh ke berkas utama bila belum ada. */
    public function getThumbUrlAttribute(): ?string
    {
        return MediaService::thumbUrl($this->path);
    }

    /** ID video YouTube untuk embed */
    public function getYoutubeIdAttribute(): ?string
    {
        if (! $this->video_url) {
            return null;
        }
        preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([\w-]{11})~', $this->video_url, $m);

        return $m[1] ?? null;
    }
}
