<?php

namespace App\Livewire\Portal;

use App\Livewire\Concerns\InteractsWithChild;
use App\Livewire\Concerns\Toasts;
use App\Models\Letter;
use App\Models\LetterRequest;
use App\Support\Notifier;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Pengajuan surat keterangan oleh wali & unduhan surat yang sudah terbit */
#[Layout('components.layouts.app')]
#[Title('Pengajuan Surat')]
class Letters extends Component
{
    use InteractsWithChild, Toasts;

    public bool $showForm = false;

    public array $form = [];

    public function create(): void
    {
        $this->resetValidation();
        $this->form = ['type' => 'keterangan_aktif', 'purpose' => ''];
        $this->showForm = true;
    }

    public function save(): void
    {
        $child = $this->child();
        abort_unless($child, 403);

        $data = $this->validate([
            'form.type' => 'required|in:'.implode(',', Letter::REQUESTABLE),
            'form.purpose' => 'required|string|max:255',
        ], [], ['form.purpose' => 'keperluan'])['form'];

        $duplicate = LetterRequest::where('student_id', $child->id)->where('type', $data['type'])->whereIn('status', ['pending', 'processing'])->exists();
        if ($duplicate) {
            $this->addError('form.type', 'Pengajuan surat jenis ini masih diproses.');

            return;
        }

        $request = LetterRequest::create($data + ['student_id' => $child->id, 'requested_by' => auth()->id()]);

        Notifier::roles(['tu'], 'Pengajuan surat dari wali', $request->type_label.' · '.$child->name, route('letters.index', ['tab' => 'permintaan']), 'mail-question');

        $this->showForm = false;
        $this->toast('Pengajuan terkirim. Tata usaha akan memproses surat Anda.');
    }

    public function render()
    {
        $child = $this->child();
        abort_unless($child, 404);

        return view('livewire.portal.letters', [
            'child' => $child,
            'requests' => LetterRequest::with('letter')->where('student_id', $child->id)->latest()->get(),
            'issued' => Letter::outgoing()->where('student_id', $child->id)->where('status', 'issued')->latest('approved_at')->get(),
        ]);
    }
}
