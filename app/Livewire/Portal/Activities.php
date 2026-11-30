<?php

namespace App\Livewire\Portal;

use App\Livewire\Concerns\InteractsWithChild;
use App\Livewire\Concerns\Toasts;
use App\Models\DailyActivity;
use App\Models\DailyNote;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/** Kegiatan kelas & buku penghubung (wali dapat menanggapi) */
#[Layout('components.layouts.app')]
#[Title('Kegiatan & Buku Penghubung')]
class Activities extends Component
{
    use InteractsWithChild, Toasts, WithPagination;

    public string $tab = 'catatan';

    public array $replies = [];

    public function updatedTab(): void
    {
        $this->resetPage();
    }

    public function reply(int $noteId): void
    {
        $child = $this->child();
        $note = DailyNote::where('student_id', $child?->id)->findOrFail($noteId);
        $this->validate(["replies.$noteId" => 'required|string|max:1000'], [], ["replies.$noteId" => 'tanggapan']);

        $note->update(['parent_reply' => $this->replies[$noteId], 'replied_at' => now()]);
        \App\Support\Notifier::users([$note->teacher], 'Tanggapan wali '.($child->nickname ?: $child->name), $this->replies[$noteId], route('learning.notes', ['tanggal' => $note->date->toDateString()]), 'message-circle');
        unset($this->replies[$noteId]);
        $this->toast('Tanggapan terkirim ke guru.');
    }

    public function render()
    {
        $child = $this->child();
        abort_unless($child, 404);

        return view('livewire.portal.activities', [
            'child' => $child,
            'notes' => $this->tab === 'catatan' ? $child->dailyNotes()->with('teacher')->paginate(10) : collect(),
            'activities' => $this->tab === 'kegiatan'
                ? DailyActivity::with('teacher')->where('class_group_id', $child->class_group_id)->where('is_published', true)->latest('date')->paginate(9)
                : collect(),
        ]);
    }
}
