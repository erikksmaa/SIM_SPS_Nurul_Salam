<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Toasts;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Manajemen pengguna, role, aktivasi akun, dan reset kata sandi */
#[Layout('components.layouts.app')]
#[Title('Pengguna & Hak Akses')]
class Users extends Component
{
    use Toasts, WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $role = '';

    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];
    public ?array $credential = null;

    public function updated($prop): void
    {
        if (in_array($prop, ['search', 'role'])) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['name' => '', 'email' => '', 'phone' => '', 'role' => 'guru', 'is_active' => true];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->resetValidation();
        $u = User::findOrFail($id);
        $this->editingId = $id;
        $this->form = $u->only(['name', 'email', 'phone', 'role', 'is_active']);
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.name' => 'required|string|max:120',
            'form.email' => ['required', 'email', Rule::unique('users', 'email')->ignore($this->editingId)],
            'form.phone' => 'nullable|string|max:30',
            'form.role' => 'required|in:'.implode(',', array_keys(User::ROLES)),
            'form.is_active' => 'boolean',
        ])['form'];

        if ($this->editingId === auth()->id() && (! $data['is_active'] || $data['role'] !== 'admin')) {
            $this->addError('form.role', 'Anda tidak dapat menonaktifkan atau menurunkan role akun sendiri.');

            return;
        }

        if ($this->editingId) {
            User::findOrFail($this->editingId)->update($data);
            $this->credential = null;
        } else {
            $password = Str::password(10, symbols: false);
            $u = User::create($data + ['password' => Hash::make($password)]);
            $this->credential = ['email' => $u->email, 'password' => $password];
        }

        $this->showForm = false;
        $this->toast('Pengguna disimpan.');
    }

    public function toggleActive(int $id): void
    {
        abort_if($id === auth()->id(), 422);
        $u = User::findOrFail($id);
        $u->update(['is_active' => ! $u->is_active]);
        $this->toast($u->is_active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }

    public function resetPassword(int $id): void
    {
        $u = User::findOrFail($id);
        $password = Str::password(10, symbols: false);
        $u->update(['password' => Hash::make($password)]);
        ActivityLog::record('updated', $u, description: 'Mereset kata sandi '.$u->name);
        $this->credential = ['email' => $u->email, 'password' => $password];
    }

    public function render()
    {
        return view('livewire.admin.users', [
            'users' => User::query()
                ->when($this->search, fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('email', 'like', "%{$this->search}%")))
                ->when($this->role, fn ($q) => $q->where('role', $this->role))
                ->orderBy('name')->paginate(20),
            'counts' => User::selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role'),
        ]);
    }
}
