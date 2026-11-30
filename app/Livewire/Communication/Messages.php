<?php

namespace App\Livewire\Communication;

use App\Livewire\Concerns\HandlesMessages;
use App\Livewire\Concerns\Toasts;
use App\Models\MessageThread;
use App\Models\Student;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Pesan pribadi guru dengan wali, satu percakapan per anak di kelompok yang diampu */
#[Layout('components.layouts.app')]
#[Title('Pesan Wali')]
class Messages extends Component
{
    use HandlesMessages, Toasts, WithFileUploads;

    #[Url(as: 'anak')]
    public ?int $studentId = null;

    public string $search = '';

    protected function students()
    {
        return Student::active()
            ->with(['classGroup', 'guardians'])
            ->whereIn('class_group_id', auth()->user()->teachingGroups()->pluck('id'))
            ->search($this->search)
            ->orderBy('name')
            ->get();
    }

    public function open(int $id): void
    {
        $this->studentId = $id;
        $this->resetValidation();
        $this->reset('body', 'attachment');
    }

    public function send(): void
    {
        $student = Student::findOrFail($this->studentId);
        $this->sendTo($student);
    }

    public function render()
    {
        $user = auth()->user();
        $students = $this->students();
        $threads = MessageThread::with('reads')->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id');

        $students = $students
            ->map(function ($s) use ($threads, $user) {
                $thread = $threads[$s->id] ?? null;
                $s->unread = $thread ? $thread->unreadCountFor($user) : 0;
                $s->last_message_at = $thread?->last_message_at;

                return $s;
            })
            ->sortByDesc(fn ($s) => $s->last_message_at?->timestamp ?? 0)
            ->values();

        $active = $this->studentId ? $students->firstWhere('id', $this->studentId) : null;
        $thread = $active ? $this->threadFor($active) : null;
        $thread?->markReadBy($user);

        return view('livewire.communication.messages', [
            'students' => $students,
            'active' => $active,
            'messages' => $thread?->messages()->with('sender')->get() ?? collect(),
            'participants' => $active ? MessageThread::participantsFor($active) : collect(),
        ]);
    }
}
