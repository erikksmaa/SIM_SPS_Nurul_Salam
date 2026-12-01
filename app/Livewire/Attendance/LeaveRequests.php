<?php

namespace App\Livewire\Attendance;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\StudentLeaveRequest;
use App\Support\Notifier;
use App\Support\Table\Filter;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Guru mengonfirmasi pengajuan izin/sakit dari wali */
#[Layout('components.layouts.app')]
#[Title('Izin dari Wali')]
class LeaveRequests extends Component
{
    use Toasts;
    use WithDataTable;

    public array $notes = [];

    protected function studentIds()
    {
        return Student::whereIn('class_group_id', auth()->user()->teachingGroups()->pluck('id'))->pluck('id');
    }

    public function review(int $id, string $decision): void
    {
        abort_unless(in_array($decision, ['approved', 'rejected'], true), 422);
        $leave = StudentLeaveRequest::with('student')->whereIn('student_id', $this->studentIds())->findOrFail($id);

        $leave->update(['status' => $decision, 'reviewed_by' => auth()->id(), 'reviewed_at' => now(), 'review_note' => $this->notes[$id] ?? null]);

        if ($decision === 'approved') {
            // Langsung masuk presensi untuk tanggal yang diajukan
            foreach (CarbonPeriod::create($leave->start_date, $leave->end_date) as $date) {
                if (! $date->isSunday()) {
                    Attendance::updateOrCreate(
                        ['student_id' => $leave->student_id, 'date' => $date->toDateString()],
                        ['class_group_id' => $leave->student->class_group_id, 'status' => $leave->type, 'note' => 'Pengajuan wali: '.$leave->reason, 'recorded_by' => auth()->id()]
                    );
                }
            }
        }

        Notifier::users([$leave->requester], 'Pengajuan '.$leave->type_label.' '.($decision === 'approved' ? 'dikonfirmasi' : 'ditolak'),
            ($leave->student->nickname ?: $leave->student->name).' · '.tanggal($leave->start_date, 'd M'), route('parent.attendance'), 'calendar-check');

        $this->toast('Pengajuan '.($decision === 'approved' ? 'dikonfirmasi' : 'ditolak').'.');
    }

    /** Riwayat keputusan untuk anak di kelompok yang diampu. */
    protected function baseQuery(): Builder
    {
        return StudentLeaveRequest::with(['student'])->whereIn('student_id', $this->studentIds())->where('status', '!=', 'pending');
    }

    protected function filters(): array
    {
        return [
            Filter::select('status', 'Keputusan', ['approved' => 'Dikonfirmasi', 'rejected' => 'Ditolak']),
            Filter::select('jenis', 'Jenis', ['S' => 'Sakit', 'I' => 'Izin'], 'type'),
            Filter::relation('anak', 'Anak', 'student_id', fn () => Student::whereKey($this->studentIds())->orderBy('name')->pluck('name', 'id')),
            Filter::dateRange('tanggal', 'Tanggal izin', 'start_date'),
        ];
    }

    protected function sortable(): array
    {
        return ['reviewed_at' => 'Tanggal dikonfirmasi', 'start_date' => 'Tanggal izin'];
    }

    /** Riwayat: keputusan terbaru di atas. */
    protected function defaultSort(): array
    {
        return ['reviewed_at', 'desc'];
    }

    public function render()
    {
        return view('livewire.attendance.leave-requests', [
            'pending' => StudentLeaveRequest::with(['student', 'requester'])->whereIn('student_id', $this->studentIds())->where('status', 'pending')->oldest()->get(),
            'history' => $this->rows(),
        ]);
    }
}
