<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class GalleryPhoto extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['taken_at' => 'date', 'is_published' => 'boolean'];

    public function getUrlAttribute(): ?string
    {
        return $this->path ? Storage::url($this->path) : null;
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
