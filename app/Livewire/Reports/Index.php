<?php

namespace App\Livewire\Reports;

use App\Livewire\Concerns\ScopesTeacherGroups;
use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\AcademicYear;
use App\Models\DevelopmentReport;
use App\Models\Student;
use App\Services\ReportService;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Laporan Perkembangan')]
class Index extends Component
{
    use ScopesTeacherGroups, Toasts, WithDataTable;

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

    protected function writePermission(): string
    {
        return 'laporan_perkembangan.kelola';
    }

    /** Kelompok dari URL hanya dipakai bila boleh diakses (guru: kelompok yang diampu). */
    protected function activeGroupId(): ?int
    {
        $groups = $this->accessibleGroups();

        return $groups->contains('id', $this->groupId) ? $this->groupId : $groups->first()?->id;
    }

    public function updatedGroupId(): void
    {
        $this->resetPage();
    }

    public function updatedYearId(): void
    {
        $this->resetPage();
    }

    protected function baseQuery(): Builder
    {
        return Student::active()->where('class_group_id', $this->activeGroupId());
    }

    protected function filters(): array
    {
        $statuses = collect(DevelopmentReport::STATUSES)->map(fn ($status) => $status[0])->prepend('Belum dibuat', 'belum');

        return [
            Filter::search('cari', ['name', 'nickname', 'nis'], 'Cari nama anak...'),
            Filter::select('status', 'Status laporan', $statuses, function (Builder $q, string $status) {
                $status === 'belum'
                    ? $q->whereDoesntHave('reports', fn ($r) => $r->where('academic_year_id', $this->yearId))
                    : $q->whereHas('reports', fn ($r) => $r->where('academic_year_id', $this->yearId)->where('status', $status));
            }),
        ];
    }

    protected function sortable(): array
    {
        return ['name' => 'Nama anak', 'diperbarui' => 'Terakhir diperbarui'];
    }

    protected function defaultSort(): array
    {
        return ['name', 'asc'];
    }

    protected function initialDirection(string $column): string
    {
        return $column === 'diperbarui' ? 'desc' : 'asc';
    }

    protected function applySort(Builder $query, string $column, string $direction): void
    {
        if ($column === 'diperbarui') {
            $query->orderBy(DevelopmentReport::select('updated_at')->whereColumn('development_reports.student_id', 'students.id')
                ->where('academic_year_id', $this->yearId)->limit(1), $direction);
        } else {
            $query->orderBy('students.name', $direction);
        }

        $query->orderBy('students.id', $direction);
    }

    public function render()
    {
        $this->groupId = $this->activeGroupId();
        $students = $this->rows();

        return view('livewire.reports.index', [
            'groups' => $this->accessibleGroups(),
            'years' => AcademicYear::orderByDesc('start_date')->get(),
            'students' => $students,
            'reports' => DevelopmentReport::where('academic_year_id', $this->yearId)->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id'),
            'pendingApproval' => auth()->user()->can('laporan_perkembangan.setujui') ? DevelopmentReport::with(['student', 'classGroup'])->where('status', 'submitted')->get() : collect(),
            'canWrite' => $this->canWrite(),
        ]);
    }
}
