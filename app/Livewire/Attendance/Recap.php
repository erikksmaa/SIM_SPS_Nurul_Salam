<?php

namespace App\Livewire\Attendance;

use App\Livewire\Concerns\WithDataTable;
use App\Models\Attendance;
use App\Models\ClassGroup;
use App\Models\Student;
use App\Support\Exports\AttendanceRecapCsv;
use App\Support\Table\Filter;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Rekap presensi bulanan per kelompok (matriks tanggal × anak).
 * Memakai tabel data versi ringan: cari, filter & urut, tanpa paginasi agar satu kelompok tetap utuh.
 */
#[Layout('components.layouts.app')]
#[Title('Rekap Presensi')]
class Recap extends Component
{
    use WithDataTable;

    #[Url(as: 'kelompok')]
    public ?int $groupId = null;

    #[Url(as: 'bulan')]
    public string $month = '';

    public function mount(): void
    {
        $this->month = $this->month ?: now()->format('Y-m');
        $this->groupId ??= $this->groups()->first()?->id;
    }

    protected function groups()
    {
        $user = auth()->user();

        return $user->isLimitedToTaughtGroups() ? $user->teachingGroups()->get() : ClassGroup::where('is_active', true)->orderBy('age_min')->get();
    }

    /** Awal bulan yang dipilih (nilai URL tidak valid → bulan ini). */
    protected function periodStart(): Carbon
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month)
            ? Carbon::createFromFormat('!Y-m', $this->month)->startOfMonth()
            : now()->startOfMonth();
    }

    /** Anak aktif di kelompok terpilih — hanya kelompok yang boleh diakses. */
    protected function baseQuery(): Builder
    {
        $group = $this->groups()->firstWhere('id', $this->groupId);

        return Student::active()->where('class_group_id', $group?->id ?? 0);
    }

    /** Presensi anak pada bulan terpilih, untuk subquery filter & urutan. */
    protected function monthRecords(): Builder
    {
        $start = $this->periodStart();

        return Attendance::whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()]);
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['name', 'nickname', 'nis'], 'Cari nama anak...'),
            Filter::select('status', 'Punya catatan', ['S' => 'Sakit', 'I' => 'Izin', 'A' => 'Alpa'],
                fn (Builder $q, string $status) => $q->whereIn('students.id', $this->monthRecords()->where('status', $status)->select('student_id'))),
        ];
    }

    protected function sortable(): array
    {
        return ['name' => 'Nama', 'hadir' => '% hadir'];
    }

    protected function defaultSort(): array
    {
        return ['name', 'asc'];
    }

    protected function applySort(Builder $query, string $column, string $direction): void
    {
        if ($column === 'hadir') {
            $rate = $this->monthRecords()->whereColumn('attendances.student_id', 'students.id')
                ->selectRaw("sum(case when status = 'H' then 1 else 0 end) / nullif(count(*), 0)");
            $query->orderBy($rate, $direction);
        }

        $query->orderBy('students.name', $column === 'name' ? $direction : 'asc')->orderBy('students.id');
    }

    protected function csvExport(): ?array
    {
        return [
            'name' => 'attendance',
            'permission' => 'rekap_presensi.ekspor',
            'headers' => AttendanceRecapCsv::headers($this->periodStart()),
            'rows' => fn () => AttendanceRecapCsv::build($this->periodStart(), $this->tableQuery()->get())[1],
        ];
    }

    public function render()
    {
        $start = $this->periodStart();
        $this->month = $start->format('Y-m');
        $end = $start->copy()->endOfMonth();
        $days = collect(CarbonPeriod::create($start, $end))->reject->isSunday()->values();
        $group = $this->groups()->firstWhere('id', $this->groupId);

        $students = $group ? $this->tableQuery()->get() : collect();
        $records = Attendance::whereIn('student_id', $students->pluck('id'))->whereBetween('date', [$start, $end])->get()
            ->groupBy('student_id')->map(fn ($r) => $r->keyBy(fn ($a) => $a->date->toDateString()));

        return view('livewire.attendance.recap', [
            'groups' => $this->groups(),
            'group' => $group,
            'students' => $students,
            'days' => $days,
            'records' => $records,
        ]);
    }
}
