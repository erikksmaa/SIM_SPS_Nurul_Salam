<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetItem extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function activityLabel(): string
    {
        return 'Pos anggaran: '.$this->description;
    }
}
