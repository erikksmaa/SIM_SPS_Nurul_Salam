<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use App\Services\RoleManager;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Manajemen pengguna: peran (bisa lebih dari satu), aktivasi akun, dan reset kata sandi */
#[Layout('components.layouts.app')]
#[Title('Pengguna')]
class Users extends Component
{
    use Toasts, WithDataTable;

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array{name: string, email: string, phone: ?string, roles: list<string>, is_active: bool} */
    public array $form = [];

    public ?array $credential = null;

    public function create(): void
    {
        Gate::authorize('pengguna.kelola');
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['name' => '', 'email' => '', 'phone' => '', 'roles' => ['guru'], 'is_active' => true];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('pengguna.kelola');
        $this->resetValidation();
        $u = User::with('roles')->findOrFail($id);
        $this->editingId = $id;
        $this->form = [...$u->only(['name', 'email', 'phone', 'is_active']), 'roles' => $u->roles->pluck('name')->all()];
        $this->showForm = true;
    }

    public function save(RoleManager $roles): void
    {
        Gate::authorize('pengguna.kelola');
        $data = $this->validate([
            'form.name' => 'required|string|max:120',
            'form.email' => ['required', 'email', Rule::unique('users', 'email')->ignore($this->editingId)],
            'form.phone' => 'nullable|string|max:30',
            'form.roles' => 'required|array|min:1',
            'form.roles.*' => 'string|exists:roles,name',
            'form.is_active' => 'boolean',
        ], [], ['form.roles' => 'peran'])['form'];

        if ($this->editingId === auth()->id() && ! $data['is_active']) {
            $this->addError('form.is_active', 'Anda tidak dapat menonaktifkan akun sendiri.');

            return;
        }

        $attributes = collect($data)->except('roles')->all();

        try {
            DB::transaction(function () use ($attributes, $data, $roles) {
                if ($this->editingId) {
                    $user = tap(User::findOrFail($this->editingId))->update($attributes);
                    $this->credential = null;
                } else {
                    $password = Str::password(10, symbols: false);
                    $user = User::create($attributes + ['password' => Hash::make($password)]);
                    $this->credential = ['email' => $user->email, 'password' => $password];
                }

                $roles->syncUserRoles($user, $data['roles'], auth()->user());
            });
        } catch (ValidationException $e) {
            $this->credential = null;
            $this->addError('form.roles', $e->getMessage());

            return;
        }

        $this->showForm = false;
        $this->toast('Pengguna disimpan.');
    }

    public function toggleActive(int $id): void
    {
        Gate::authorize('pengguna.kelola');
        abort_if($id === auth()->id(), 422);
        $u = User::findOrFail($id);
        $u->update(['is_active' => ! $u->is_active]);
        $this->toast($u->is_active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }

    public function resetPassword(int $id): void
    {
        Gate::authorize('pengguna.kelola');
        $u = User::findOrFail($id);
        $password = Str::password(10, symbols: false);
        $u->update(['password' => Hash::make($password)]);
        ActivityLog::record('updated', $u, description: 'Mereset kata sandi '.$u->name);
        $this->credential = ['email' => $u->email, 'password' => $password];
    }

    protected function baseQuery(): Builder
    {
        return User::with('roles');
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['name', 'email', 'phone'], 'Nama / email / HP...'),
            Filter::select('peran', 'Peran', fn () => Role::orderBy('label')->get()->mapWithKeys(fn (Role $r) => [$r->name => $r->display_name]),
                fn (Builder $q, string $role) => $q->whereHas('roles', fn ($r) => $r->where('name', $role))),
            Filter::select('akun', 'Status', ['1' => 'Aktif', '0' => 'Nonaktif'], 'is_active'),
            Filter::dateRange('login', 'Login terakhir', 'last_login_at'),
            Filter::boolean('belum_login', 'Belum pernah login', fn (Builder $q) => $q->whereNull('last_login_at')),
        ];
    }

    protected function sortable(): array
    {
        return ['name' => 'Nama', 'last_login_at' => 'Login terakhir', 'created_at' => 'Terbaru dibuat'];
    }

    protected function defaultSort(): array
    {
        return ['name', 'asc'];
    }

    public function render()
    {
        $allRoles = Role::withCount('users')->get()
            ->sortBy(fn (Role $role) => [$role->is_system ? 0 : 1, array_search($role->name, array_keys(config('hak_akses.peran_bawaan')), true), $role->display_name])
            ->values();

        return view('livewire.admin.users', [
            'users' => $this->rows(),
            'allRoles' => $allRoles,
            'portalRole' => config('hak_akses.peran_portal'),
        ]);
    }
}
