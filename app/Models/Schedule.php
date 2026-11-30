<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/** Jadwal harian mingguan per ruang & kelompok, dengan deteksi bentrok. */
class Schedule extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    public const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function getTimeRangeAttribute(): string
    {
        return substr($this->start_time, 0, 5).'–'.substr($this->end_time, 0, 5);
    }

    /**
     * Cari jadwal lain di hari yang sama dengan waktu tumpang tindih dan memakai
     * ruang, kelompok, atau guru yang sama.
     *
     * @param  array{id?: int|null, day_of_week: int, start_time: string, end_time: string, room: string, class_group_id?: int|null, teacher_id?: int|null}  $slot
     * @return Collection<int, array{schedule: self, reasons: list<string>}>
     */
    public static function conflictsFor(array $slot): Collection
    {
        return static::with(['classGroup', 'teacher'])
            ->where('day_of_week', $slot['day_of_week'])
            ->when($slot['id'] ?? null, fn ($q, $id) => $q->whereKeyNot($id))
            ->where('start_time', '<', $slot['end_time'])
            ->where('end_time', '>', $slot['start_time'])
            ->get()
            ->map(function (self $other) use ($slot) {
                $reasons = [];
                if (mb_strtolower(trim($other->room)) === mb_strtolower(trim($slot['room']))) {
                    $reasons[] = 'ruang '.$other->room;
                }
                if (! empty($slot['class_group_id']) && (int) $other->class_group_id === (int) $slot['class_group_id']) {
                    $reasons[] = 'kelompok '.$other->classGroup?->name;
                }
                if (! empty($slot['teacher_id']) && (int) $other->teacher_id === (int) $slot['teacher_id']) {
                    $reasons[] = 'guru '.$other->teacher?->name;
                }

                return ['schedule' => $other, 'reasons' => $reasons];
            })
            ->filter(fn ($c) => $c['reasons'] !== [])
            ->values();
    }

    public function activityLabel(): string
    {
        return 'Jadwal: '.$this->title.' ('.(self::DAYS[$this->day_of_week] ?? '').' '.$this->time_range.')';
    }
}
