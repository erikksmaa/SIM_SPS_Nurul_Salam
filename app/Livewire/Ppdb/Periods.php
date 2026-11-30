<?php

namespace App\Livewire\Ppdb;

use App\Livewire\Concerns\Toasts;
use App\Models\PpdbPeriod;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Periode PPDB')]
class Periods extends Component
{
    use Toasts;

    public bool $showForm = false;

    public ?int $editingId = null;

    public array $form = [];

    protected function defaults(): array
    {
        return [
            'name' => '', 'academic_year' => (now()->year + 1).'/'.(now()->year + 2), 'wave' => 'Gelombang 1',
            'start_date' => today()->toDateString(), 'end_date' => today()->addMonths(2)->toDateString(),
            'quota' => 30, 'registration_fee' => 100000, 'reenrollment_fee' => 500000,
            'min_age_months' => 36, 'max_age_months' => 78, 'requirements' => '', 'description' => '', 'is_active' => true,
        ];
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = $this->defaults();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->resetValidation();
        $period = PpdbPeriod::findOrFail($id);
        $this->editingId = $id;
        $this->form = array_merge($this->defaults(), $period->only(array_keys($this->defaults())));
        $this->form['start_date'] = $period->start_date->toDateString();
        $this->form['end_date'] = $period->end_date->toDateString();
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.name' => 'required|string|max:120',
            'form.academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'form.wave' => 'required|string|max:40',
            'form.start_date' => 'required|date',
            'form.end_date' => 'required|date|after_or_equal:form.start_date',
            'form.quota' => 'required|integer|min:1|max:500',
            'form.registration_fee' => 'required|integer|min:0',
            'form.reenrollment_fee' => 'required|integer|min:0',
            'form.min_age_months' => 'required|integer|min:12|max:120',
            'form.max_age_months' => 'required|integer|gte:form.min_age_months|max:120',
            'form.requirements' => 'nullable|string|max:3000',
            'form.description' => 'nullable|string|max:1000',
            'form.is_active' => 'boolean',
        ], [], ['form.academic_year' => 'tahun ajaran', 'form.end_date' => 'tanggal tutup'])['form'];

        PpdbPeriod::updateOrCreate(['id' => $this->editingId], $data);

        $this->showForm = false;
        $this->toast('Periode PPDB disimpan.');
    }

    public function delete(int $id): void
    {
        $period = PpdbPeriod::withCount('registrations')->findOrFail($id);

        if ($period->registrations_count > 0) {
            $this->toast('Periode tidak bisa dihapus karena sudah ada pendaftar. Nonaktifkan saja.', 'error');

            return;
        }

        $period->delete();
        $this->toast('Periode dihapus.');
    }

    public function render()
    {
        return view('livewire.ppdb.periods', [
            'periods' => PpdbPeriod::withCount('registrations')->latest('start_date')->get(),
        ]);
    }
}
