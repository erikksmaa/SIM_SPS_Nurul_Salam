<?php

namespace App\Livewire\Staff;

use App\Livewire\Concerns\Toasts;
use App\Models\StaffAttendance;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\StaffAttendanceService;
use App\Support\WorkCalendar;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Rekap presensi guru & pegawai per bulan, detail per hari, dan koreksi manual beralasan */
#[Layout('components.layouts.app')]
#[Title('Presensi Pegawai')]
class Attendance extends Component
{
    use Toasts;

    #[Url(as: 'bulan')]
    public string $month = '';

    #[Url(as: 'pegawai', except: '')]
    public string $userId = '';

    public bool $showDetail = false;

    #[Locked]
    public ?int $detailUserId = null;

    #[Locked]
    public ?string $detailDate = null;

    public array $correction = ['status' => 'H', 'check_in' => '', 'check_out' => '', 'reason' => ''];

    public function mount(): void
    {
        $this->month = preg_match('/^\d{4}-\d{2}$/', $this->month) ? $this->month : now()->format('Y-m');
    }

    public function openDetail(int $userId, string $date): void
    {
        $user = User::attendanceRequired()->findOrFail($userId);
        $day = Carbon::parse($date);
        abort_if($day->isAfter(today()), 422);

        $record = StaffAttendance::where('user_id', $user->id)->where('date', $day->toDateString())->first();

        $this->resetValidation();
        $this->detailUserId = $user->id;
        $this->detailDate = $day->toDateString();
        $this->correction = [
            'status' => $record?->status ?? 'H',
            'check_in' => $record?->check_in ? substr($record->check_in, 0, 5) : '',
            'check_out' => $record?->check_out ? substr($record->check_out, 0, 5) : '',
            'reason' => '',
        ];
        $this->showDetail = true;
    }

    public function saveCorrection(StaffAttendanceService $service): void
    {
        Gate::authorize('kelola-presensi-pegawai');

        $data = $this->validate([
            'correction.status' => 'required|in:'.implode(',', array_keys(StaffAttendance::STATUSES)),
            'correction.check_in' => 'nullable|required_if:correction.status,H|date_format:H:i',
            'correction.check_out' => 'nullable|date_format:H:i|after:correction.check_in',
            'correction.reason' => 'required|string|min:5|max:255',
        ], [], [
            'correction.check_in' => 'jam datang', 'correction.check_out' => 'jam pulang', 'correction.reason' => 'alasan koreksi',
        ])['correction'];

        $user = User::attendanceRequired()->findOrFail($this->detailUserId);
        $service->correct($user, Carbon::parse($this->detailDate), $data, $data['reason'], auth()->user());

        $this->showDetail = false;
        $this->toast('Koreksi presensi '.$user->name.' disimpan dan tercatat di audit.');
    }

    /**
     * Tanggal kolom rekap: hari kerja (menurut jadwal mana pun yang dipakai) sampai hari ini, tanpa hari libur.
     *
     * @return Collection<int, Carbon>
     */
    protected function days(Carbon $start, Carbon $end, Collection $holidays): Collection
    {
        $workingIsoDays = WorkSchedule::pluck('days')->flatten()->map(fn ($d) => (int) $d)->unique();

        return collect(CarbonPeriod::create($start, $end))
            ->filter(fn (Carbon $d) => $workingIsoDays->contains($d->isoWeekday()) && ! $holidays->has($d->toDateString()))
            ->values();
    }

    public function render()
    {
        $start = Carbon::createFromFormat('Y-m-d', $this->month.'-01')->startOfMonth();
        $monthEnd = $start->copy()->endOfMonth();
        $end = $monthEnd->copy()->min(today());

        $holidays = WorkCalendar::holidaysBetween($start, $monthEnd);
        $days = $end->greaterThanOrEqualTo($start) ? $this->days($start, $end, $holidays) : collect();

        $allStaff = User::attendanceRequired()->with('workSchedule')->orderBy('name')->get();
        $staff = $this->userId ? $allStaff->where('id', (int) $this->userId)->values() : $allStaff;
        $default = WorkSchedule::default();

        $records = StaffAttendance::whereBetween('date', [$start->toDateString(), $monthEnd->toDateString()])
            ->whereIn('user_id', $staff->pluck('id'))->get()
            ->groupBy('user_id')->map(fn ($items) => $items->keyBy(fn ($i) => $i->date->toDateString()));

        $detail = null;
        if ($this->showDetail && $this->detailUserId) {
            $detail = [
                'user' => $allStaff->firstWhere('id', $this->detailUserId),
                'record' => StaffAttendance::with(['checkInKiosk', 'checkOutKiosk', 'recorder'])
                    ->where('user_id', $this->detailUserId)->where('date', $this->detailDate)->first(),
            ];
        }

        return view('livewire.staff.attendance', [
            'allStaff' => $allStaff,
            'staff' => $staff,
            'days' => $days,
            'holidays' => $holidays,
            'records' => $records,
            'schedules' => $staff->mapWithKeys(fn (User $u) => [$u->id => $u->workSchedule ?? $default]),
            'detail' => $detail,
            'canCorrect' => Gate::allows('kelola-presensi-pegawai'),
        ]);
    }
}
