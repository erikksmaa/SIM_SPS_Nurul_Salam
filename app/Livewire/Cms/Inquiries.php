<?php

namespace App\Livewire\Cms;

use App\Livewire\Concerns\Toasts;
use App\Models\Inquiry;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/** Pertanyaan dari calon orang tua / pengunjung website */
#[Layout('components.layouts.app')]
#[Title('Pesan Masuk')]
class Inquiries extends Component
{
    use Toasts, WithPagination;

    public array $replies = [];

    public function markReplied(int $id): void
    {
        Inquiry::findOrFail($id)->update(['status' => 'dibalas', 'reply' => $this->replies[$id] ?? null]);
        $this->toast('Ditandai sudah dibalas.');
    }

    public function render()
    {
        return view('livewire.cms.inquiries', ['inquiries' => Inquiry::orderByRaw("status = 'dibalas'")->latest()->paginate(15)]);
    }
}
