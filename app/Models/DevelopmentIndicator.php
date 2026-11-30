<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DevelopmentIndicator extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function aspect(): BelongsTo
    {
        return $this->belongsTo(DevelopmentAspect::class, 'development_aspect_id');
    }
}
