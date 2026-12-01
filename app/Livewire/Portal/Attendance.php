<?php

namespace App\Livewire\Portal;

use App\Livewire\Concerns\InteractsWithChild;
use App\Livewire\Concerns\Toasts;
use App\Models\StudentLeaveRequest;
use App\Services\MediaService;
use App\Support\Notifier;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Kehadiran anak & pengajuan izin/sakit oleh wali */
#[Layout('components.layouts.app')]
#[Title('Kehadiran')]
class Attendance extends Component
{
    use InteractsWithChild, Toasts, WithFileUploads;

    #[Url(as: 'bulan')]
    public string $month = '';

    public bool $showForm = false;

    public array $form = [];

    public $attachment;

    public function mount(): void
    {
        $this->month = $this->month ?: now()->format('Y-m');
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->attachment = null;
        $this->form = ['type' => 'S', 'start_date' => today()->toDateString(), 'end_date' => today()->toDateString(), 'reason' => ''];
        $this->showForm = true;
    }

    public function save(): void
    {
        $child = $this->child();
        abort_unless($child, 403);

        $data = $this->validate([
            'form.type' => 'required|in:S,I',
            'form.start_date' => 'required|date|after_or_equal:'.today()->subDays(3)->toDateString(),
            'form.end_date' => 'required|date|after_or_equal:form.start_date',
            'form.reason' => 'required|string|max:1000',
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048', MediaService::rule()],
        ], [], ['form.reason' => 'alasan', 'form.start_date' => 'tanggal mulai'])['form'];

        StudentLeaveRequest::create($data + [
            'student_id' => $child->id,
            'requested_by' => auth()->id(),
            'attachment' => $this->attachment ? app(MediaService::class)->store($this->attachment, 'student-leaves', 'local', 'document', 'attachment') : null,
        ]);

        $teachers = collect([$child->classGroup?->homeroomTeacher, $child->classGroup?->assistantTeacher])->filter();
        Notifier::users($teachers, 'Pengajuan '.($data['type'] === 'S' ? 'sakit' : 'izin').' dari wali',
            ($child->nickname ?: $child->name).' · '.tanggal($data['start_date'], 'd M'), route('attendance.leaves'), 'mail-question');

        $this->showForm = false;
        $this->toast('Pengajuan terkirim ke guru kelompok.');
    }

    public function render()
    {
        $child = $this->child();
        abort_unless($child, 404);

        $start = Carbon::createFromFormat('Y-m-d', $this->month.'-01');
        $records = $child->attendances()->whereBetween('date', [$start, $start->copy()->endOfMonth()])->get()->keyBy(fn ($a) => $a->date->toDateString());

        return view('livewire.portal.attendance', [
            'child' => $child,
            'start' => $start,
            'records' => $records,
            'summary' => $records->countBy('status'),
            'requests' => $child->leaveRequests()->take(10)->get(),
        ]);
    }
}
