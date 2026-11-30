<?php

namespace App\Livewire\Ppdb;

use App\Models\PpdbPeriod;
use App\Models\PpdbRegistration;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Pendaftar PPDB')]
class Registrations extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(as: 'periode', except: '')]
    public string $period = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $base = PpdbRegistration::query()->when($this->period, fn ($q) => $q->where('ppdb_period_id', $this->period));

        return view('livewire.ppdb.registrations', [
            'registrations' => (clone $base)->with('period')
                ->when($this->search, fn ($q) => $q->where(fn ($q) => $q->where('child_name', 'like', "%{$this->search}%")
                    ->orWhere('registration_number', 'like', "%{$this->search}%")))
                ->when($this->status, fn ($q) => $q->where('status', $this->status))
                ->latest()->paginate(15),
            'counts' => (clone $base)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'periods' => PpdbPeriod::latest('start_date')->pluck('name', 'id'),
        ]);
    }
}
