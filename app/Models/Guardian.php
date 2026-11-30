<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Guardian extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    public const RELATIONS = ['ayah' => 'Ayah', 'ibu' => 'Ibu', 'wali' => 'Wali'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class)->withPivot('is_primary');
    }

    public function getRelationLabelAttribute(): string
    {
        return self::RELATIONS[$this->relation] ?? $this->relation;
    }

    public function activityLabel(): string
    {
        return 'Wali: '.$this->name;
    }
}
