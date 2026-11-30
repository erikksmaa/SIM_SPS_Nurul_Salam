<?php

namespace App\Livewire\Master;

use App\Livewire\Concerns\Toasts;
use App\Models\DevelopmentAspect;
use App\Models\DevelopmentIndicator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Indikator perkembangan per aspek. Indikator final mengikuti kurikulum sekolah. */
#[Layout('components.layouts.app')]
#[Title('Indikator Perkembangan')]
class Indicators extends Component
{
    use Toasts;

    public array $new = [];

    public ?int $editingId = null;

    public string $editText = '';

    public function add(int $aspectId): void
    {
        $this->validate(["new.$aspectId" => 'required|string|max:300'], [], ["new.$aspectId" => 'indikator']);
        $aspect = DevelopmentAspect::findOrFail($aspectId);
        $aspect->indicators()->create([
            'code' => $aspect->code.'.'.($aspect->indicators()->count() + 1),
            'description' => $this->new[$aspectId],
            'age_group' => null,
        ]);
        unset($this->new[$aspectId]);
        $this->toast('Indikator ditambahkan.');
    }

    public function startEdit(int $id): void
    {
        $this->editingId = $id;
        $this->editText = DevelopmentIndicator::findOrFail($id)->description;
    }

    public function saveEdit(): void
    {
        $this->validate(['editText' => 'required|string|max:300']);
        DevelopmentIndicator::findOrFail($this->editingId)->update(['description' => $this->editText]);
        $this->editingId = null;
        $this->toast('Indikator diperbarui.');
    }

    public function toggle(int $id): void
    {
        $i = DevelopmentIndicator::findOrFail($id);
        $i->update(['is_active' => ! $i->is_active]);
    }

    public function render()
    {
        return view('livewire.master.indicators', [
            'aspects' => DevelopmentAspect::with(['indicators' => fn ($q) => $q->orderBy('id')])->orderBy('sort')->get(),
        ]);
    }
}
