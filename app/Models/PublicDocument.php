<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Dokumen sekolah yang boleh diunduh umum (KOSP, kalender pendidikan, SOP, formulir). Terpisah dari arsip internal. */
class PublicDocument extends Model
{
    use FlushesPublicCache, HasFactory, LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['is_published' => 'boolean', 'download_count' => 'integer', 'size' => 'integer'];

    public const CATEGORIES = ['KOSP', 'Kalender Pendidikan', 'Program Tahunan', 'Program Semester', 'SOP & Tata Tertib', 'Form Administrasi', 'Lainnya'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function getExtensionAttribute(): string
    {
        return strtolower(pathinfo($this->file_name, PATHINFO_EXTENSION)) ?: 'file';
    }

    public function activityLabel(): string
    {
        return 'Dokumen publik: '.$this->title;
    }
}
