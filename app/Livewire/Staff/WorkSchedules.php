<?php

namespace App\Livewire\Staff;

use App\Livewire\Concerns\Toasts;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Jam kerja pegawai: satu jadwal default + jadwal khusus yang ditetapkan per pegawai */
#[Layout('components.layouts.app')]
#[Title('Jam Kerja')]
class WorkSchedules extends Component
{
    use Toasts;

    public bool $showForm = false;

    public ?int $editingId = null;

    public array $form = [];

    public function boot(): void
    {
        Gate::authorize('jam_kerja.kelola');
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['name' => '', 'days' => ['1', '2', '3', '4', '5', '6'], 'check_in_start' => '06:30', 'check_in_time' => '07:15',
            'late_tolerance_minutes' => 10, 'check_out_time' => '11:30', 'min_work_minutes' => 240, 'is_default' => false];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $s = WorkSchedule::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $id;
        $this->form = [
            'name' => $s->name,
            'days' => array_map('strval', $s->days ?? []),
            'check_in_start' => substr($s->check_in_start, 0, 5),
            'check_in_time' => substr($s->check_in_time, 0, 5),
            'late_tolerance_minutes' => $s->late_tolerance_minutes,
            'check_out_time' => substr($s->check_out_time, 0, 5),
            'min_work_minutes' => $s->min_work_minutes,
            'is_default' => $s->is_default,
        ];
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.name' => 'required|string|max:80',
            'form.days' => 'required|array|min:1',
            'form.days.*' => 'integer|between:1,7',
            'form.check_in_start' => 'required|date_format:H:i',
            'form.check_in_time' => 'required|date_format:H:i|after_or_equal:form.check_in_start',
            'form.late_tolerance_minutes' => 'required|integer|between:0,180',
            'form.check_out_time' => 'required|date_format:H:i|after:form.check_in_time',
            'form.min_work_minutes' => 'required|integer|between:0,720',
            'form.is_default' => 'boolean',
        ], [], [
            'form.name' => 'nama jadwal', 'form.days' => 'hari kerja', 'form.check_in_start' => 'presensi dibuka',
            'form.check_in_time' => 'jam masuk', 'form.check_out_time' => 'jam pulang',
            'form.late_tolerance_minutes' => 'toleransi terlambat', 'form.min_work_minutes' => 'masa kerja minimal',
        ])['form'];

        $data['days'] = collect($data['days'])->map(fn ($d) => (int) $d)->unique()->sort()->values()->all();

        DB::transaction(function () use ($data) {
            $schedule = $this->editingId ? WorkSchedule::findOrFail($this->editingId) : new WorkSchedule;

            // Harus selalu ada satu jadwal default
            if ($schedule->is_default && ! $data['is_default']) {
                $data['is_default'] = true;
            }

            $schedule->fill($data)->save();

            if ($schedule->is_default) {
                WorkSchedule::whereKeyNot($schedule->id)->where('is_default', true)->update(['is_default' => false]);
            }
        });

        $this->showForm = false;
        $this->toast('Jam kerja disimpan.');
    }

    public function delete(int $id): void
    {
        $schedule = WorkSchedule::findOrFail($id);
        abort_if($schedule->is_default, 422, 'Jadwal default tidak dapat dihapus.');

        $schedule->delete(); // pegawai yang memakai jadwal ini kembali ke jadwal default
        $this->toast('Jam kerja dihapus. Pegawai terkait memakai jadwal default.');
    }

    public function assign(int $userId, ?string $scheduleId): void
    {
        $user = User::attendanceRequired()->findOrFail($userId);
        $id = $scheduleId ? WorkSchedule::findOrFail((int) $scheduleId)->id : null;

        $user->update(['work_schedule_id' => $id]);
        $this->toast('Jam kerja '.$user->name.' diperbarui.');
    }

    public function render()
    {
        return view('livewire.staff.work-schedules', [
            'schedules' => WorkSchedule::withCount('users')->orderByDesc('is_default')->orderBy('name')->get(),
            'staff' => User::attendanceRequired()->with('employee')->orderBy('name')->get(),
        ]);
    }
}
