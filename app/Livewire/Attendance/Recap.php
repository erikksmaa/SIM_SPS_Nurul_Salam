<?php

namespace App\Livewire\Attendance;

use App\Models\Attendance;
use App\Models\ClassGroup;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Rekap presensi bulanan per kelompok (matriks tanggal × anak) */
#[Layout('components.layouts.app')]
#[Title('Rekap Presensi')]
class Recap extends Component
{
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

        return $user->hasRole('guru') ? $user->teachingGroups()->get() : ClassGroup::where('is_active', true)->orderBy('age_min')->get();
    }

    public function render()
    {
        $start = Carbon::createFromFormat('Y-m-d', $this->month.'-01');
        $end = $start->copy()->endOfMonth();
        $days = collect(CarbonPeriod::create($start, $end))->reject->isSunday()->values();
        $group = $this->groups()->firstWhere('id', $this->groupId);

        $students = $group ? $group->students()->orderBy('name')->get() : collect();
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
