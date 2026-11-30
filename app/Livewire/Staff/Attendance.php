<?php

namespace App\Livewire\Staff;

use App\Models\StaffAttendance;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Rekap presensi guru & pegawai per bulan */
#[Layout('components.layouts.app')]
#[Title('Presensi Pegawai')]
class Attendance extends Component
{
    #[Url(as: 'bulan')]
    public string $month = '';

    public function mount(): void
    {
        $this->month = $this->month ?: now()->format('Y-m');
    }

    public function render()
    {
        $start = Carbon::createFromFormat('Y-m-d', $this->month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $days = collect(CarbonPeriod::create($start, min($end, today())))->reject->isSunday()->values();

        $records = StaffAttendance::whereBetween('date', [$start, $end])->get()
            ->groupBy('user_id')->map(fn ($items) => $items->keyBy(fn ($i) => $i->date->toDateString()));

        return view('livewire.staff.attendance', [
            'staff' => User::staff()->where('role', '!=', 'admin')->where('is_active', true)->orderBy('name')->get(),
            'days' => $days,
            'records' => $records,
        ]);
    }
}
