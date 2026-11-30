<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HealthIncident extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['occurred_at' => 'datetime', 'guardian_notified' => 'boolean'];

    public const TYPES = ['sakit' => 'Sakit', 'insiden' => 'Insiden', 'kecelakaan' => 'Kecelakaan'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
