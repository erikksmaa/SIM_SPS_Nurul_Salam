<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Carbon\CarbonInterface;
use Database\Factories\WorkScheduleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/** Jam kerja pegawai. Satu baris bertanda is_default dipakai bila pegawai tidak punya jadwal khusus. */
class WorkSchedule extends Model
{
    /** @use HasFactory<WorkScheduleFactory> */
    use HasFactory, LogsActivity;

    protected $guarded = ['id'];

    protected $casts = [
        'days' => 'array',
        'is_default' => 'boolean',
        'late_tolerance_minutes' => 'integer',
        'min_work_minutes' => 'integer',
    ];

    /** Hari ISO-8601 (1 = Senin … 7 = Minggu) */
    public const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public static function default(): ?self
    {
        return static::where('is_default', true)->first() ?? static::orderBy('id')->first();
    }

    public static function for(User $user): ?self
    {
        return $user->workSchedule ?? static::default();
    }

    public function worksOn(CarbonInterface $date): bool
    {
        return in_array($date->isoWeekday(), array_map('intval', $this->days ?? []), true);
    }

    public function checkInStartOn(CarbonInterface $date): Carbon
    {
        return Carbon::parse($date->toDateString().' '.$this->check_in_start);
    }

    public function checkInOn(CarbonInterface $date): Carbon
    {
        return Carbon::parse($date->toDateString().' '.$this->check_in_time);
    }

    public function checkOutOn(CarbonInterface $date): Carbon
    {
        return Carbon::parse($date->toDateString().' '.$this->check_out_time);
    }

    /** Menit keterlambatan dihitung dari jam masuk, hanya bila melewati batas toleransi. */
    public function lateMinutes(CarbonInterface $at): int
    {
        $checkIn = $this->checkInOn($at);

        if ($at->lessThanOrEqualTo($checkIn->copy()->addMinutes($this->late_tolerance_minutes))) {
            return 0;
        }

        return self::minutesBetween($checkIn, $at);
    }

    /** Menit pulang lebih awal: terhadap jam pulang atau terhadap masa kerja minimal, mana yang lebih besar. */
    public function earlyLeaveMinutes(CarbonInterface $checkIn, CarbonInterface $at): int
    {
        $checkOut = $this->checkOutOn($at);
        $byClock = $at->lessThan($checkOut) ? self::minutesBetween($at, $checkOut) : 0;
        $byDuration = $this->min_work_minutes > 0 ? max(0, $this->min_work_minutes - self::minutesBetween($checkIn, $at)) : 0;

        return max($byClock, $byDuration);
    }

    public function getDaysLabelAttribute(): string
    {
        $days = array_map('intval', $this->days ?? []);
        sort($days);

        return collect($days)->map(fn (int $d) => mb_substr(self::DAYS[$d] ?? '?', 0, 3))->implode(', ');
    }

    public function activityLabel(): string
    {
        return 'Jam kerja: '.$this->name;
    }

    public static function minutesBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        return (int) max(0, floor(($to->getTimestamp() - $from->getTimestamp()) / 60));
    }
}
