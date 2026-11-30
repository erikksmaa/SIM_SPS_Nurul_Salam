<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeType extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_monthly' => 'boolean', 'is_active' => 'boolean'];

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public static function byCode(string $code): ?self
    {
        return static::where('code', $code)->first();
    }
}
