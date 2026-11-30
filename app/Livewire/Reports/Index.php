<?php

namespace App\Livewire\Reports;

use App\Livewire\Concerns\ScopesTeacherGroups;
use App\Livewire\Concerns\Toasts;
use App\Models\AcademicYear;
use App\Models\DevelopmentReport;
use App\Models\Student;
use App\Services\ReportService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Laporan Perkembangan')]
class Index extends Component
{
    use ScopesTeacherGroups, Toasts;

    #[Url(as: 'kelompok')]
    public ?int $groupId = null;

    #[Url(as: 'semester')]
    public ?int $yearId = null;

    public function mount(): void
    {
        $this->groupId ??= $this->accessibleGroups()->first()?->id;
        $this->yearId ??= AcademicYear::current()?->id;
    }

    public function generate(?int $studentId = null): void
    {
        abort_unless($this->canWrite(), 403);
        $this->ensureGroupAccess($this->groupId);
        $year = AcademicYear::findOrFail($this->yearId);
        $service = app(ReportService::class);

        $students = Student::active()->where('class_group_id', $this->groupId)
            ->when($studentId, fn ($q) => $q->whereKey($studentId))->get();

        foreach ($students as $student) {
            $service->generateDraft($student, $year);
        }

        if ($studentId) {
            $report = DevelopmentReport::where(['student_id' => $studentId, 'academic_year_id' => $year->id])->first();
            $this->redirectRoute('reports.edit', $report, navigate: true);

            return;
        }

        $this->toast($students->count().' draf laporan disiapkan dari observasi, presensi, dan pertumbuhan.');
    }

    public function render()
    {
        $students = Student::active()->where('class_group_id', $this->groupId)->orderBy('name')->get();

        return view('livewire.reports.index', [
            'groups' => $this->accessibleGroups(),
            'years' => AcademicYear::orderByDesc('start_date')->get(),
            'students' => $students,
            'reports' => DevelopmentReport::where('academic_year_id', $this->yearId)->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id'),
            'pendingApproval' => auth()->user()->hasRole('kepsek') ? DevelopmentReport::with(['student', 'classGroup'])->where('status', 'submitted')->get() : collect(),
            'canWrite' => $this->canWrite(),
        ]);
    }
}
