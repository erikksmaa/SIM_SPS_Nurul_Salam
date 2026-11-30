<?php

namespace App\Livewire\Staff;

use App\Models\StaffAttendance;
use App\Models\WorkSchedule;
use App\Support\WorkCalendar;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Presensi milik pegawai yang sedang login: status hari ini, riwayat bulanan, total, kartu QR */
#[Layout('components.layouts.app')]
#[Title('Presensi Saya')]
class MyAttendance extends Component
{
    #[Url(as: 'bulan')]
    public string $month = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->isStaff(), 403);
        $this->month = preg_match('/^\d{4}-\d{2}$/', $this->month) ? $this->month : now()->format('Y-m');
    }

    public function render()
    {
        $user = auth()->user();
        $start = Carbon::createFromFormat('Y-m-d', $this->month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth()->min(today());

        $records = StaffAttendance::where('user_id', $user->id)->whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->orderByDesc('date')->get()->keyBy(fn ($r) => $r->date->toDateString());

        $workdays = $end->greaterThanOrEqualTo($start) ? WorkCalendar::workdaysBetween($user, $start, $end) : collect();
        $holidays = WorkCalendar::holidaysBetween($start, $start->copy()->endOfMonth());

        $rows = $workdays->reverse()->map(fn (Carbon $d) => ['date' => $d, 'record' => $records->get($d->toDateString())])
            ->merge($records->reject(fn ($r, $date) => $workdays->contains(fn ($d) => $d->toDateString() === $date))
                ->map(fn ($r) => ['date' => $r->date, 'record' => $r]))
            ->sortByDesc(fn ($row) => $row['date']->toDateString())->values();

        $present = $records->where('status', 'H');

        return view('livewire.staff.my-attendance', [
            'today' => $records->get(today()->toDateString()) ?? StaffAttendance::where('user_id', $user->id)->where('date', today()->toDateString())->first(),
            'schedule' => WorkSchedule::for($user),
            'isWorkdayToday' => WorkCalendar::isWorkday($user, today()),
            'rows' => $rows,
            'holidays' => $holidays,
            'totals' => [
                'present' => $present->count(),
                'late' => $present->where('late_minutes', '>', 0)->count(),
                'late_minutes' => $present->sum('late_minutes'),
                'leave' => $records->whereIn('status', ['I', 'S', 'C'])->count(),
                'absent' => $records->where('status', 'A')->count(),
            ],
            'card' => $user->activeQrCard,
        ]);
    }
}
