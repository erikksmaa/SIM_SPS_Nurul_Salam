<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\LogsActivity;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Employee extends Model
{
    use FlushesPublicCache, LogsActivity;

    protected $guarded = ['id'];

    protected $casts = [
        'birth_date' => 'date',
        'joined_at' => 'date',
        'org_order' => 'integer',
        'show_on_website' => 'boolean',
        'public_education' => 'array',
        'public_certifications' => 'array',
    ];

    /** Tingkat pada bagan struktur organisasi website */
    public const ORG_LEVELS = [
        'pimpinan' => 'Pimpinan',
        'pendidik' => 'Pendidik',
        'tenaga_kependidikan' => 'Tenaga kependidikan',
    ];

    /** Tingkat struktur: yang diatur di CMS, atau otomatis dari peran (kepsek → pimpinan, guru → pendidik). */
    public function orgLevel(): string
    {
        if ($this->org_level && isset(self::ORG_LEVELS[$this->org_level])) {
            return $this->org_level;
        }

        return match (true) {
            (bool) $this->user?->hasRole('kepsek') => 'pimpinan',
            (bool) $this->user?->hasRole('guru') => 'pendidik',
            default => 'tenaga_kependidikan',
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Pegawai yang tampil di website: akun aktif, bukan akun admin sistem/wali, dan tidak disembunyikan. */
    public function scopeOnWebsite(Builder $query): Builder
    {
        return $query->where('show_on_website', true)
            ->whereHas('user', fn ($q) => $q->where('is_active', true)->whereHas('roles', fn ($r) => $r->whereNotIn('name', ['admin', 'wali'])));
    }

    /** Foto khusus website (bukan avatar akun pribadi). */
    public function getPublicPhotoUrlAttribute(): ?string
    {
        return $this->public_photo ? Storage::url($this->public_photo) : null;
    }

    public function getPublicPhotoThumbUrlAttribute(): ?string
    {
        return MediaService::thumbUrl($this->public_photo);
    }

    public function activityLabel(): string
    {
        return 'Data pegawai: '.$this->user?->name;
    }
}
