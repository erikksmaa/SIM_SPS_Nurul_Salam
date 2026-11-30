<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\DevelopmentAspect;
use App\Models\DevelopmentReport;
use App\Models\Observation;
use App\Models\Student;

/**
 * Menyusun draf laporan semester dari observasi, presensi, dan pertumbuhan fisik.
 * Narasi otomatis hanya draf awal — guru wajib meninjau & menyunting.
 */
class ReportService
{
    public function generateDraft(Student $student, AcademicYear $year): DevelopmentReport
    {
        $report = DevelopmentReport::firstOrNew([
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
        ]);

        if ($report->exists && $report->is_locked) {
            return $report;
        }

        $observations = Observation::with('indicator')
            ->where('student_id', $student->id)
            ->whereBetween('observed_at', [$year->start_date, $year->end_date])
            ->get()
            ->groupBy('development_aspect_id');

        $narratives = $report->narratives ?? [];
        $nickname = $student->nickname ?: strtok($student->name, ' ');

        foreach (DevelopmentAspect::ordered() as $aspect) {
            if (! empty($narratives[$aspect->code])) {
                continue; // jangan timpa narasi yang sudah ditulis guru
            }

            $items = $observations->get($aspect->id, collect());

            if ($items->isEmpty()) {
                $narratives[$aspect->code] = '';
                continue;
            }

            $latest = $items->sortByDesc('observed_at')->first();
            $levelText = strtolower(Observation::LEVELS[$latest->level][0]);
            $highlights = $items->sortByDesc('observed_at')->take(3)
                ->map(fn ($o) => rtrim($o->note, '.'))->implode('; ');

            $narratives[$aspect->code] = "Pada aspek {$aspect->name}, Ananda {$nickname} {$levelText}. "
                ."Catatan pengamatan: {$highlights}.";
        }

        $attendance = Attendance::where('student_id', $student->id)
            ->whereBetween('date', [$year->start_date, $year->end_date])
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $growth = $student->growthRecords()
            ->whereBetween('measured_at', [$year->start_date, $year->end_date])->get();

        $report->fill([
            'class_group_id' => $student->class_group_id,
            'teacher_id' => $report->teacher_id ?? auth()->id(),
            'narratives' => $narratives,
            'summary' => [
                'attendance' => [
                    'H' => (int) ($attendance['H'] ?? 0),
                    'S' => (int) ($attendance['S'] ?? 0),
                    'I' => (int) ($attendance['I'] ?? 0),
                    'A' => (int) ($attendance['A'] ?? 0),
                ],
                'growth_first' => $growth->first()?->only(['measured_at', 'weight', 'height', 'head_circumference']),
                'growth_last' => $growth->last()?->only(['measured_at', 'weight', 'height', 'head_circumference']),
            ],
            'status' => $report->status ?? 'draft',
        ])->save();

        return $report;
    }
}
