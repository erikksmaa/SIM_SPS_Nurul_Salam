<?php

namespace App\Livewire\Staff;

use App\Livewire\Concerns\Toasts;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Data Pegawai')]
class Index extends Component
{
    use Toasts;

    public bool $showForm = false;

    public ?int $editingId = null;

    public array $form = [];

    public ?string $newPassword = null;

    public string $search = '';

    public function create(): void
    {
        Gate::authorize('kelola-pegawai');
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['name' => '', 'email' => '', 'phone' => '', 'role' => 'guru', 'nip' => '', 'position' => 'Guru Kelas', 'employment_status' => 'Honorer',
            'gender' => 'P', 'birth_place' => '', 'birth_date' => '', 'education' => '', 'address' => '', 'joined_at' => today()->toDateString(),
            'experience' => '', 'certificates' => '', 'trainings' => ''];
        $this->showForm = true;
    }

    public function edit(int $userId): void
    {
        Gate::authorize('kelola-pegawai');
        $this->resetValidation();
        $user = User::with('employee')->findOrFail($userId);
        $e = $user->employee ?? new Employee;
        $this->editingId = $userId;
        $this->form = [
            ...$user->only(['name', 'email', 'phone', 'role']),
            ...collect($e->only(['nip', 'position', 'employment_status', 'gender', 'birth_place', 'education', 'address', 'experience', 'certificates', 'trainings']))->map(fn ($v) => $v ?? '')->all(),
            'birth_date' => $e->birth_date?->toDateString() ?? '',
            'joined_at' => $e->joined_at?->toDateString() ?? '',
        ];
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('kelola-pegawai');
        $this->validate([
            'form.name' => 'required|string|max:120',
            'form.email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($this->editingId)],
            'form.phone' => 'nullable|string|max:30',
            // TU tidak dapat membuat akun administrator
            'form.role' => 'required|in:kepsek,guru,tu,bendahara',
            'form.position' => 'required|string|max:60',
            'form.employment_status' => 'required|string|max:30',
            'form.gender' => 'nullable|in:L,P',
            'form.birth_date' => 'nullable|date',
            'form.joined_at' => 'nullable|date',
        ], [], ['form.role' => 'peran sistem', 'form.position' => 'jabatan']);

        $f = collect($this->form)->map(fn ($v) => $v === '' ? null : $v);
        $this->newPassword = null;

        DB::transaction(function () use ($f) {
            $userData = $f->only(['name', 'email', 'phone', 'role'])->all();

            if ($this->editingId) {
                $user = tap(User::findOrFail($this->editingId))->update($userData);
            } else {
                $this->newPassword = Str::password(10, symbols: false);
                $user = User::create($userData + ['password' => Hash::make($this->newPassword), 'is_active' => true]);
            }

            Employee::updateOrCreate(['user_id' => $user->id], $f->except(['name', 'email', 'phone', 'role'])->all());
        });

        $this->showForm = false;
        $this->toast($this->newPassword ? 'Pegawai ditambahkan. Kata sandi awal tampil di atas tabel.' : 'Data pegawai disimpan.');
    }

    public function render()
    {
        return view('livewire.staff.index', [
            'staff' => User::staff()->with('employee')
                ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
                ->where('role', '!=', 'admin')
                ->orderByRaw("case role when 'kepsek' then 0 when 'guru' then 1 else 2 end")->orderBy('name')->get(),
            'roles' => collect(User::ROLES)->only(['kepsek', 'guru', 'tu', 'bendahara'])->all(),
        ]);
    }
}
