<?php

namespace App\Livewire\Portal;

use App\Livewire\Concerns\HandlesMessages;
use App\Livewire\Concerns\InteractsWithChild;
use App\Livewire\Concerns\Toasts;
use App\Models\MessageThread;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Pesan pribadi wali dengan guru kelompok anak */
#[Layout('components.layouts.app')]
#[Title('Pesan ke Guru')]
class Messages extends Component
{
    use HandlesMessages, InteractsWithChild, Toasts, WithFileUploads;

    public function send(): void
    {
        $child = $this->child();
        abort_unless($child, 403);
        $this->sendTo($child);
    }

    public function render()
    {
        $child = $this->child();
        abort_unless($child, 404);

        $thread = $this->threadFor($child);
        $thread->markReadBy(auth()->user());

        return view('livewire.portal.messages', [
            'child' => $child,
            'messages' => $thread->messages()->with('sender')->get(),
            'participants' => MessageThread::participantsFor($child),
        ]);
    }
}
