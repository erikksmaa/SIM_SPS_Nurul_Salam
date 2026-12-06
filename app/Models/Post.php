<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\LogsActivity;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Post extends Model
{
    use FlushesPublicCache, LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['is_published' => 'boolean', 'published_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saving(function (Post $post) {
            if (blank($post->slug)) {
                $slug = Str::slug($post->title);
                $post->slug = static::where('slug', $slug)->where('id', '!=', $post->id)->exists()
                    ? $slug.'-'.Str::lower(Str::random(4))
                    : $slug;
            }
            $post->excerpt ??= Str::limit(strip_tags($post->body), 160);
        });
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true)->where('published_at', '<=', now());
    }

    public function getCoverUrlAttribute(): ?string
    {
        return $this->cover ? Storage::url($this->cover) : null;
    }

    /** Versi kecil (thumbnail) untuk daftar & avatar; jatuh ke berkas utama bila belum ada. */
    public function getCoverThumbUrlAttribute(): ?string
    {
        return MediaService::thumbUrl($this->cover);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function activityLabel(): string
    {
        return 'Berita: '.$this->title;
    }
}
