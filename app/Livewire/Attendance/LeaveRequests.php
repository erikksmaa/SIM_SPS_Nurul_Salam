<?php

namespace App\Livewire\Attendance;

use App\Livewire\Concerns\Toasts;
use App\Models\Attendance;
use App\Models\StudentLeaveRequest;
use App\Support\Notifier;
use Carbon\CarbonPeriod;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Guru mengonfirmasi pengajuan izin/sakit dari wali */
#[Layout('components.layouts.app')]
#[Title('Izin dari Wali')]
class LeaveRequests extends Component
{
    use Toasts;

    public array $notes = [];

    protected function studentIds()
    {
        return \App\Models\Student::whereIn('class_group_id', auth()->user()->teachingGroups()->pluck('id'))->pluck('id');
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

    public function render()
    {
        $ids = $this->studentIds();

        return view('livewire.attendance.leave-requests', [
            'pending' => StudentLeaveRequest::with(['student', 'requester'])->whereIn('student_id', $ids)->where('status', 'pending')->oldest()->get(),
            'history' => StudentLeaveRequest::with(['student'])->whereIn('student_id', $ids)->where('status', '!=', 'pending')->latest('reviewed_at')->take(20)->get(),
        ]);
    }
}
