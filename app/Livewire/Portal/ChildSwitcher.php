<?php

namespace App\Livewire\Portal;

use App\Livewire\Concerns\InteractsWithChild;
use Livewire\Component;

class ChildSwitcher extends Component
{
    use InteractsWithChild;

    public function switchTo(int $id): void
    {
        abort_unless($this->children()->contains('id', $id), 403);
        session(['active_child_id' => $id]);

        // Muat ulang halaman agar seluruh konten menyesuaikan anak terpilih
        $this->redirect(request()->header('Referer') ?: route('parent.home'), navigate: true);
    }

    public function render()
    {
        return view('livewire.portal.child-switcher', [
            'children' => $this->children(),
            'active' => $this->child(),
        ]);
    }
}
