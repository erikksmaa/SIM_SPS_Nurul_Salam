<?php

namespace App\Support\Exports;

use App\Models\Attendance;
use App\Models\Student;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Matriks rekap presensi anak per bulan (kolom = tanggal sekolah). */
class AttendanceRecapCsv
{
    /**
     * @return list<string>
     */
    public static function headers(Carbon $month): array
    {
        return ['NIS', 'Nama', ...self::days($month)->map(fn ($d) => $d->format('d'))->all(), 'Hadir', 'Sakit', 'Izin', 'Alpa'];
    }

    /**
     * Hari sekolah (Senin–Sabtu) dalam bulan tersebut.
     *
     * @return Collection<int, Carbon>
     */
    public static function days(Carbon $month): Collection
    {
        $start = $month->copy()->startOfMonth();

        return collect(CarbonPeriod::create($start, $start->copy()->endOfMonth()))->reject->isSunday()->values();
    }

    /**
     * @param  Collection<int, Student>  $students  urutan baris CSV
     * @return array{0: list<string>, 1: Collection<int, list<mixed>>}
     */
    public static function build(Carbon $month, Collection $students): array
    {
        $start = $month->copy()->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $days = self::days($month);

        $records = Attendance::whereIn('student_id', $students->pluck('id'))->whereBetween('date', [$start, $end])->get()
            ->groupBy('student_id')->map(fn ($r) => $r->keyBy(fn ($a) => $a->date->toDateString()));

        $rows = $students->map(function ($s) use ($days, $records) {
            $r = $records[$s->id] ?? collect();
            $counts = $r->countBy('status');

            return [$s->nis, $s->name, ...$days->map(fn ($d) => $r[$d->toDateString()]->status ?? '')->all(),
                $counts['H'] ?? 0, $counts['S'] ?? 0, $counts['I'] ?? 0, $counts['A'] ?? 0];
        });

        return [self::headers($month), $rows];
    }
}
