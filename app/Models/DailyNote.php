<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyNote extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['date' => 'date', 'replied_at' => 'datetime'];

    public const MOODS = ['ceria' => '😊 Ceria', 'biasa' => '🙂 Biasa', 'sedih' => '😢 Sedih', 'rewel' => '😣 Rewel'];
    public const MEALS = ['habis' => 'Habis', 'setengah' => 'Setengah', 'sedikit' => 'Sedikit', 'tidak' => 'Tidak makan'];
    public const RESTS = ['cukup' => 'Istirahat cukup', 'kurang' => 'Kurang istirahat', 'tidak' => 'Tidak istirahat'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
