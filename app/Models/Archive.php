<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Arsip digital terpusat: dokumen unggahan dan arsip otomatis dari modul lain (mis. surat). */
class Archive extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['document_date' => 'date'];

    public const CATEGORIES = [
        'surat' => 'Surat-menyurat',
        'legalitas' => 'Legalitas & perizinan',
        'kurikulum' => 'Kurikulum & pembelajaran',
        'kesiswaan' => 'Kesiswaan',
        'kepegawaian' => 'Kepegawaian',
        'keuangan' => 'Keuangan',
        'sarpras' => 'Sarana & prasarana',
        'lainnya' => 'Lainnya',
    ];

    /** Tingkat akses arsip → role yang boleh membuka */
    /** Tingkat akses arsip => [label, izin yang dibutuhkan untuk melihat] */
    public const ACCESS = [
        'semua_pegawai' => ['Semua pegawai', 'arsip.lihat'],
        'pimpinan' => ['Pimpinan & TU', 'arsip.kelola'],
        'keuangan' => ['Keuangan', 'kas.lihat'],
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /** Hanya arsip yang boleh dilihat user (berdasarkan tingkat akses) */
    public function scopeVisibleTo($query, User $user)
    {
        $levels = collect(self::ACCESS)->filter(fn ($a) => $user->can($a[1]))->keys()->all();

        return $query->whereIn('access', $levels);
    }

    public function isAccessibleBy(User $user): bool
    {
        return isset(self::ACCESS[$this->access]) && $user->can(self::ACCESS[$this->access][1]);
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function getSizeLabelAttribute(): string
    {
        return $this->size >= 1048576
            ? number_format($this->size / 1048576, 1, ',', '.').' MB'
            : max(1, (int) round($this->size / 1024)).' KB';
    }

    public function activityLabel(): string
    {
        return 'Arsip: '.$this->title;
    }
}
