<?php

namespace App\Livewire\Staff;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Role;
use App\Models\StaffAttendance;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\StaffAttendanceService;
use App\Support\Exports\StaffAttendanceCsv;
use App\Support\Table\Filter;
use App\Support\WorkCalendar;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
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
    use Toasts, WithDataTable;

    #[Url(as: 'bulan')]
    public string $month = '';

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

    /** Presensi bulan terpilih (untuk filter, urutan, dan ekspor). */
    protected function monthRecords(): Builder
    {
        $start = Carbon::createFromFormat('!Y-m', $this->month)->startOfMonth();

        return StaffAttendance::whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()]);
    }

    protected function baseQuery(): Builder
    {
        return User::attendanceRequired()->with('workSchedule');
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['name', 'employee.position'], 'Cari nama pegawai...'),
            Filter::relation('pegawai', 'Pegawai', 'id', fn () => User::attendanceRequired()->orderBy('name')->pluck('name', 'id')),
            Filter::select('peran', 'Peran', fn () => Role::whereNotIn('name', ['wali'])->get()->mapWithKeys(fn (Role $r) => [$r->name => $r->display_name]),
                fn (Builder $q, string $role) => $q->whereHas('roles', fn ($r) => $r->where('name', $role))),
            Filter::select('status', 'Punya catatan', ['A' => 'Alpa', 'I' => 'Izin', 'S' => 'Sakit', 'C' => 'Cuti'],
                fn (Builder $q, string $status) => $q->whereIn('users.id', $this->monthRecords()->where('status', $status)->select('user_id'))),
            Filter::boolean('terlambat', 'Pernah terlambat', fn (Builder $q) => $q->whereIn('users.id', $this->monthRecords()->where('late_minutes', '>', 0)->select('user_id'))),
            Filter::boolean('tanpa_pulang', 'Tanpa presensi pulang', fn (Builder $q) => $q->whereIn('users.id', $this->monthRecords()->where('no_check_out', true)->select('user_id'))),
        ];
    }

    protected function sortable(): array
    {
        return ['name' => 'Nama', 'terlambat' => 'Total terlambat'];
    }

    protected function defaultSort(): array
    {
        return ['name', 'asc'];
    }

    protected function initialDirection(string $column): string
    {
        return $column === 'terlambat' ? 'desc' : 'asc';
    }

    protected function applySort(Builder $query, string $column, string $direction): void
    {
        if ($column === 'terlambat') {
            $query->orderBy($this->monthRecords()->whereColumn('staff_attendances.user_id', 'users.id')->selectRaw('coalesce(sum(late_minutes), 0)'), $direction);
        }

        $query->orderBy('users.name', $column === 'name' ? $direction : 'asc')->orderBy('users.id');
    }

    protected function csvExport(): ?array
    {
        return [
            'name' => 'staff-attendance',
            'permission' => 'presensi_pegawai.ekspor',
            'headers' => StaffAttendanceCsv::headers(),
            'rows' => function () {
                $order = $this->tableQuery()->pluck('users.id')->flip();

                return $this->monthRecords()->with(StaffAttendanceCsv::WITH)->whereIn('user_id', $order->keys())->orderBy('date')->get()
                    ->sortBy(fn ($r) => $r->date->toDateString().'|'.str_pad((string) $order[$r->user_id], 6, '0', STR_PAD_LEFT))
                    ->map(StaffAttendanceCsv::row(...));
            },
        ];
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
        Gate::authorize('presensi_pegawai.kelola');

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
        $staff = $this->tableQuery()->get();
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
            'canCorrect' => Gate::allows('presensi_pegawai.kelola'),
        ]);
    }
}
