<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DevelopmentAspect extends Model
{
    protected $guarded = ['id'];

    public function indicators(): HasMany
    {
        return $this->hasMany(DevelopmentIndicator::class);
    }

    public static function ordered()
    {
        return static::orderBy('sort')->get();
    }
}
