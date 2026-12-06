<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    use FlushesPublicCache;

    protected $guarded = ['id'];

    protected $casts = ['is_published' => 'boolean'];
}
