<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Announcement extends Model
{
    use FlushesPublicCache, LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['published_at' => 'datetime', 'is_urgent' => 'boolean', 'is_public' => 'boolean'];

    public const AUDIENCES = [
        'semua' => 'Semua',
        'orang_tua' => 'Seluruh Orang Tua',
        'pegawai' => 'Guru & Pegawai',
        'kelompok' => 'Orang Tua Kelompok Tertentu',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function reads(): HasMany
    {
        return $this->hasMany(AnnouncementRead::class);
    }

    /** Pengumuman yang boleh dilihat oleh user tertentu */
    public function scopeVisibleTo($query, User $user)
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());

        if ($user->isParent()) {
            $groupIds = $user->children()->pluck('class_group_id')->filter()->unique();

            return $query->where(fn ($q) => $q->whereIn('audience', ['semua', 'orang_tua'])
                ->orWhere(fn ($q) => $q->where('audience', 'kelompok')->whereIn('class_group_id', $groupIds)));
        }

        return $query->whereIn('audience', ['semua', 'pegawai', 'kelompok', 'orang_tua']);
    }

    public function isReadBy(User $user): bool
    {
        return $this->reads->contains('user_id', $user->id);
    }

    public function activityLabel(): string
    {
        return 'Pengumuman: '.$this->title;
    }
}
