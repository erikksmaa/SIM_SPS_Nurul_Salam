<?php

namespace App\Livewire\Staff;

use App\Livewire\Concerns\Toasts;
use App\Models\ActivityLog;
use App\Models\AttendanceKiosk;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Kelola perangkat kios presensi: tambah, nonaktifkan, link aktivasi, cabut perangkat */
#[Layout('components.layouts.app')]
#[Title('Kios Presensi')]
class Kiosks extends Component
{
    use Toasts;

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array{name: string, location: string} */
    public array $form = ['name' => '', 'location' => ''];

    public ?string $activationUrl = null;

    public ?string $activationFor = null;

    public function boot(): void
    {
        Gate::authorize('kios.kelola');
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['name' => '', 'location' => ''];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $kiosk = AttendanceKiosk::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $id;
        $this->form = ['name' => $kiosk->name, 'location' => (string) $kiosk->location];
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.name' => 'required|string|max:80',
            'form.location' => 'nullable|string|max:120',
        ], [], ['form.name' => 'nama kios', 'form.location' => 'lokasi'])['form'];

        $kiosk = $this->editingId ? AttendanceKiosk::findOrFail($this->editingId) : new AttendanceKiosk;
        $kiosk->fill($data)->save();

        $this->showForm = false;
        $this->toast($this->editingId ? 'Kios diperbarui.' : 'Kios dibuat. Buat link aktivasi untuk perangkatnya.');
    }

    public function toggle(int $id): void
    {
        $kiosk = AttendanceKiosk::findOrFail($id);
        $kiosk->update(['is_active' => ! $kiosk->is_active]);
        $this->toast($kiosk->is_active ? 'Kios diaktifkan kembali.' : 'Kios dinonaktifkan. QR di layarnya tidak berlaku lagi.');
    }

    public function activationLink(int $id): void
    {
        $kiosk = AttendanceKiosk::findOrFail($id);
        abort_unless($kiosk->is_active, 422, 'Aktifkan kios terlebih dahulu.');

        $this->activationUrl = route('kiosk.activate', $kiosk->createActivationToken());
        $this->activationFor = $kiosk->name;
        ActivityLog::record('issued', $kiosk, [], 'Membuat link aktivasi perangkat untuk kios '.$kiosk->name);
    }

    public function revokeDevice(int $id): void
    {
        $kiosk = AttendanceKiosk::findOrFail($id);
        $kiosk->revokeDevice();
        ActivityLog::record('revoked', $kiosk, [], 'Mencabut perangkat kios presensi '.$kiosk->name);
        $this->toast('Perangkat kios dicabut. Layar kios akan meminta aktivasi ulang.');
    }

    public function render()
    {
        return view('livewire.staff.kiosks', [
            'kiosks' => AttendanceKiosk::orderByDesc('is_active')->orderBy('name')->get(),
        ]);
    }
}
