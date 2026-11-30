<?php

namespace App\Livewire\Master;

use App\Livewire\Concerns\Toasts;
use App\Models\FeeType;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Jenis Biaya')]
class FeeTypes extends Component
{
    use Toasts;

    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];

    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['code' => '', 'name' => '', 'default_amount' => 0, 'is_monthly' => false, 'description' => '', 'is_active' => true];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->resetValidation();
        $this->editingId = $id;
        $this->form = FeeType::findOrFail($id)->only(['code', 'name', 'default_amount', 'is_monthly', 'description', 'is_active']);
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->form['code'] = Str::upper(Str::slug($this->form['code'] ?: $this->form['name'], '_'));
        $data = $this->validate([
            'form.code' => 'required|max:20|unique:fee_types,code,'.($this->editingId ?? 'NULL'),
            'form.name' => 'required|string|max:80',
            'form.default_amount' => 'required|integer|min:0',
            'form.is_monthly' => 'boolean',
            'form.description' => 'nullable|string|max:500',
            'form.is_active' => 'boolean',
        ], [], ['form.code' => 'kode', 'form.name' => 'nama', 'form.default_amount' => 'nominal'])['form'];

        // Kode biaya sistem tidak boleh diubah karena dipakai alur otomatis
        if ($this->editingId && in_array(FeeType::find($this->editingId)->code, ['PENDAFTARAN', 'DAFTAR_ULANG', 'SPP'])) {
            unset($data['code']);
        }

        FeeType::updateOrCreate(['id' => $this->editingId], $data);
        $this->showForm = false;
        $this->toast('Jenis biaya disimpan.');
    }

    public function render()
    {
        return view('livewire.master.fee-types', ['types' => FeeType::withCount('invoices')->orderBy('id')->get()]);
    }
}
