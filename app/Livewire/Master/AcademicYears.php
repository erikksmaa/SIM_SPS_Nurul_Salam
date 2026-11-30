<?php

namespace App\Livewire\Master;

use App\Livewire\Concerns\Toasts;
use App\Models\AcademicYear;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Tahun Ajaran')]
class AcademicYears extends Component
{
    use Toasts;

    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];

    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $y = now()->year;
        $this->form = ['name' => "$y/".($y + 1), 'semester' => 1, 'start_date' => "$y-07-01", 'end_date' => "$y-12-31"];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->resetValidation();
        $a = AcademicYear::findOrFail($id);
        $this->editingId = $id;
        $this->form = ['name' => $a->name, 'semester' => $a->semester, 'start_date' => $a->start_date->toDateString(), 'end_date' => $a->end_date->toDateString()];
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.name' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'form.semester' => 'required|in:1,2',
            'form.start_date' => 'required|date',
            'form.end_date' => 'required|date|after:form.start_date',
        ], [], ['form.name' => 'tahun ajaran'])['form'];

        $exists = AcademicYear::where('name', $data['name'])->where('semester', $data['semester'])->where('id', '!=', $this->editingId)->exists();
        if ($exists) {
            $this->addError('form.semester', 'Semester ini sudah ada.');

            return;
        }

        AcademicYear::updateOrCreate(['id' => $this->editingId], $data);
        $this->showForm = false;
        $this->toast('Tahun ajaran disimpan.');
    }

    public function activate(int $id): void
    {
        AcademicYear::findOrFail($id)->activate();
        $this->toast('Semester aktif diperbarui. Observasi & laporan baru akan memakai semester ini.');
    }

    public function render()
    {
        return view('livewire.master.academic-years', ['years' => AcademicYear::orderByDesc('start_date')->get()]);
    }
}
