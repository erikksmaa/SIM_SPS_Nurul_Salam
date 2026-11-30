<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PpdbDocument extends Model
{
    protected $guarded = ['id'];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(PpdbRegistration::class, 'ppdb_registration_id');
    }

    public function getTypeLabelAttribute(): string
    {
        return PpdbRegistration::DOCUMENT_TYPES[$this->type] ?? $this->type;
    }

    /** Dokumen pribadi disimpan di disk privat & diakses lewat rute terproteksi */
    public function getUrlAttribute(): string
    {
        return route('files.show', ['type' => 'ppdb', 'id' => $this->id]);
    }
}
