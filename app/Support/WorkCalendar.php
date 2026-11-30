<?php

namespace App\Support;

use App\Models\Event;
use App\Models\StaffLeave;
use App\Models\User;
use App\Models\WorkSchedule;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Hari kerja pegawai: mengikuti jam kerja (work_schedules.days) dan agenda libur (events.is_holiday). */
class WorkCalendar
{
    /** Agenda libur yang mencakup tanggal tersebut */
    public static function holidayOn(CarbonInterface $date): ?Event
    {
        $day = $date->toDateString();

        return Event::where('is_holiday', true)
            ->whereDate('start_at', '<=', $day)
            ->where(fn ($q) => $q->whereDate('end_at', '>=', $day)
                ->orWhere(fn ($q) => $q->whereNull('end_at')->whereDate('start_at', $day)))
            ->first();
    }

    /**
     * Semua tanggal libur dalam rentang.
     *
     * @return Collection<string, string> tanggal (Y-m-d) => judul agenda
     */
    public static function holidaysBetween(CarbonInterface $start, CarbonInterface $end): Collection
    {
        $dates = collect();

        $events = Event::where('is_holiday', true)
            ->whereDate('start_at', '<=', $end->toDateString())
            ->where(fn ($q) => $q->whereDate('end_at', '>=', $start->toDateString())
                ->orWhere(fn ($q) => $q->whereNull('end_at')->whereDate('start_at', '>=', $start->toDateString())))
            ->get();

        foreach ($events as $event) {
            $last = $event->end_at && $event->end_at->greaterThan($event->start_at) ? $event->end_at : $event->start_at;
            foreach (CarbonPeriod::create($event->start_at->copy()->startOfDay(), $last->copy()->startOfDay()) as $day) {
                if ($day->betweenIncluded($start->copy()->startOfDay(), $end->copy()->endOfDay())) {
                    $dates[$day->toDateString()] = $event->title;
                }
            }
        }

        return $dates;
    }

    public static function isWorkday(User $user, CarbonInterface $date): bool
    {
        $schedule = WorkSchedule::for($user);

        return $schedule !== null && $schedule->worksOn($date) && static::holidayOn($date) === null;
    }

    /**
     * Tanggal kerja pegawai dalam rentang (tanpa hari libur).
     *
     * @return Collection<int, Carbon>
     */
    public static function workdaysBetween(User $user, CarbonInterface $start, CarbonInterface $end): Collection
    {
        $schedule = WorkSchedule::for($user);
        $holidays = static::holidaysBetween($start, $end);

        return collect(CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay()))
            ->filter(fn (Carbon $d) => $schedule?->worksOn($d) && ! $holidays->has($d->toDateString()))
            ->values();
    }

    public static function approvedLeaveOn(User $user, CarbonInterface $date): ?StaffLeave
    {
        return StaffLeave::where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $date->toDateString())
            ->whereDate('end_date', '>=', $date->toDateString())
            ->first();
    }
}
