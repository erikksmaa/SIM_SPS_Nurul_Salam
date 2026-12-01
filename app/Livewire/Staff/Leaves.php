<?php

namespace App\Livewire\Staff;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\ActivityLog;
use App\Models\StaffAttendance;
use App\Models\StaffLeave;
use App\Models\User;
use App\Services\MediaService;
use App\Services\StaffAttendanceService;
use App\Support\Notifier;
use App\Support\Table\Filter;
use App\Support\WorkCalendar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Pengajuan izin, sakit, dan cuti pegawai dengan persetujuan kepala sekolah */
#[Layout('components.layouts.app')]
#[Title('Izin & Cuti Pegawai')]
class Leaves extends Component
{
    use Toasts, WithDataTable, WithFileUploads;

    public bool $showForm = false;

    public array $form = [];

    public $attachment;

    public array $notes = [];

    public array $substitutes = [];

    public function create(): void
    {
        $this->resetValidation();
        $this->form = ['type' => 'izin', 'start_date' => today()->toDateString(), 'end_date' => today()->toDateString(), 'reason' => ''];
        $this->attachment = null;
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.type' => 'required|in:izin,sakit,cuti',
            'form.start_date' => 'required|date',
            'form.end_date' => 'required|date|after_or_equal:form.start_date',
            'form.reason' => 'required|string|max:1000',
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048', MediaService::rule()],
        ], [], ['form.reason' => 'alasan', 'form.end_date' => 'tanggal selesai'])['form'];

        $leave = StaffLeave::create($data + [
            'user_id' => auth()->id(),
            'attachment' => $this->attachment ? app(MediaService::class)->store($this->attachment, 'staff-leaves', 'local', 'document', 'attachment') : null,
        ]);

        Notifier::roles(['kepsek'], 'Pengajuan '.$leave->type.' pegawai', auth()->user()->name.' mengajukan '.$leave->type.' '.$leave->days.' hari.', route('approvals'), 'plane');

        $this->showForm = false;
        $this->toast('Pengajuan terkirim ke kepala sekolah.');
    }

    public function decide(int $id, string $decision): void
    {
        Gate::authorize('izin_cuti.setujui');
        $leave = StaffLeave::with('user')->findOrFail($id);

        // Pengaju tidak boleh menyetujui pengajuannya sendiri
        abort_if($leave->user_id === auth()->id(), 403, 'Pengaju tidak dapat menyetujui pengajuannya sendiri.');
        abort_unless($leave->status === 'pending' && in_array($decision, ['approved', 'rejected'], true), 422);

        $leave->update([
            'status' => $decision,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'approval_note' => $this->notes[$id] ?? null,
            'substitute_id' => $this->substitutes[$id] ?? null,
        ]);

        if ($decision === 'approved') {
            // Presensi pegawai otomatis terisi pada hari kerja (jam kerja + agenda libur) selama periode izin/cuti
            foreach (WorkCalendar::workdaysBetween($leave->user, $leave->start_date, $leave->end_date) as $date) {
                StaffAttendance::updateOrCreate(['user_id' => $leave->user_id, 'date' => $date->toDateString()],
                    ['status' => StaffAttendanceService::LEAVE_STATUS[$leave->type], 'note' => $leave->reason]);
            }
            Notifier::roles(['tu'], 'Siapkan guru pengganti', $leave->user->name.' '.$leave->type.' '.tanggal($leave->start_date, 'd M').'–'.tanggal($leave->end_date, 'd M').'.', route('staff.leaves'), 'users-round');
        }

        ActivityLog::record($decision, $leave);
        Notifier::users([$leave->user], 'Pengajuan '.$leave->type.' '.($decision === 'approved' ? 'disetujui' : 'ditolak'), $this->notes[$id] ?? '', route('staff.leaves'), 'stamp');

        $this->toast('Keputusan disimpan.');
    }

    /** Pengelola izin melihat semua pengajuan; pegawai lain hanya pengajuannya sendiri. */
    protected function baseQuery(): Builder
    {
        $user = auth()->user();

        return StaffLeave::with(['user', 'substitute', 'approver'])
            ->when(! $user->can('izin_cuti.kelola'), fn ($q) => $q->where('user_id', $user->id));
    }

    protected function filters(): array
    {
        return array_values(array_filter([
            Filter::select('status', 'Status', collect(StaffLeave::STATUSES)->map(fn ($status) => $status[0])),
            Filter::select('jenis', 'Jenis', StaffLeave::TYPES, 'type'),
            auth()->user()->can('izin_cuti.kelola')
                ? Filter::relation('pegawai', 'Pegawai', 'user_id', fn () => User::staff()->orderBy('name')->pluck('name', 'id'))
                : null,
            Filter::dateRange('tanggal', 'Tanggal izin', 'start_date'),
        ]));
    }

    protected function sortable(): array
    {
        return ['created_at' => 'Tanggal pengajuan', 'start_date' => 'Tanggal mulai'];
    }

    public function render()
    {
        $user = auth()->user();
        $canSeeAll = $user->can('izin_cuti.kelola');

        return view('livewire.staff.leaves', [
            'leaves' => $this->rows(),
            'pending' => $canSeeAll ? StaffLeave::with('user')->where('status', 'pending')->oldest()->get() : collect(),
            'teachers' => User::role('guru')->where('is_active', true)->pluck('name', 'id'),
            'canSeeAll' => $canSeeAll,
        ]);
    }
}
