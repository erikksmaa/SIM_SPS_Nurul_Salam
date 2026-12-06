<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kategori agenda berwarna untuk kalender website (dikelola di halaman Agenda & Kalender). */
class EventCategory extends Model
{
    use FlushesPublicCache, HasFactory;

    protected $guarded = ['id'];

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }
}
