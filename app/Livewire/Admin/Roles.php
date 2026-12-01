<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Toasts;
use App\Models\Role;
use App\Services\RoleManager;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Peran & hak akses: daftar peran, peran custom (tambah/salin/hapus), dan matriks modul × aksi.
 * Aturan yang dikunci di kode dijelaskan di halaman dan dijaga oleh App\Services\RoleManager.
 */
#[Layout('components.layouts.app')]
#[Title('Peran & Hak Akses')]
class Roles extends Component
{
    use Toasts;

    #[Url(as: 'peran')]
    public ?int $roleId = null;

    /** @var array<string, bool> 'modul:aksi' => dicentang (titik diganti titik dua agar tidak dibaca Livewire sebagai path bersarang) */
    public array $matrix = [];

    public bool $showForm = false;

    /** @var array{label: string, description: string, copy_from: ?int} */
    public array $form = ['label' => '', 'description' => '', 'copy_from' => null];

    public function mount(): void
    {
        $this->roleId ??= Role::where('name', 'admin')->value('id');
        $this->loadMatrix();
    }

    public function selectRole(int $id): void
    {
        $this->roleId = $id;
        $this->resetValidation();
        $this->loadMatrix();
    }

    /** Centang semua aksi modul ini, atau kosongkan bila semuanya sudah dicentang. */
    public function toggleModule(string $module): void
    {
        $names = collect(array_keys(config("hak_akses.modul.{$module}.aksi", [])))->map(fn ($action) => "{$module}:{$action}");
        $allChecked = $names->every(fn ($name) => $this->matrix[$name] ?? false);

        foreach ($names as $name) {
            $this->matrix[$name] = ! $allChecked;
        }
    }

    public function savePermissions(RoleManager $manager): void
    {
        Gate::authorize('hak_akses.kelola');

        try {
            $permissions = array_map(fn (string $key) => str_replace(':', '.', $key), array_keys(array_filter($this->matrix)));
            $manager->updatePermissions($this->role(), $permissions, auth()->user());
        } catch (ValidationException $e) {
            $this->loadMatrix();
            $this->addError('role', $e->getMessage());

            return;
        }

        $this->toast('Hak akses peran '.$this->role()->display_name.' disimpan.');
    }

    public function create(?int $copyFrom = null): void
    {
        Gate::authorize('hak_akses.kelola');
        $this->resetValidation();
        $source = $copyFrom ? Role::find($copyFrom) : null;
        $this->form = [
            'label' => $source ? 'Salinan '.$source->display_name : '',
            'description' => '',
            'copy_from' => $source?->id,
        ];
        $this->showForm = true;
    }

    public function saveRole(RoleManager $manager): void
    {
        Gate::authorize('hak_akses.kelola');
        $data = $this->validate([
            'form.label' => 'required|string|max:80|unique:roles,label',
            'form.description' => 'nullable|string|max:255',
            'form.copy_from' => 'nullable|exists:roles,id',
        ], [], ['form.label' => 'nama peran'])['form'];

        try {
            $role = $manager->create($data['label'], $data['description'] ?: null, $data['copy_from'] ? Role::find($data['copy_from']) : null);
        } catch (ValidationException $e) {
            $this->addError('form.label', $e->getMessage());

            return;
        }

        $this->showForm = false;
        $this->selectRole($role->id);
        $this->toast('Peran '.$role->display_name.' dibuat.');
    }

    public function deleteRole(RoleManager $manager, int $id): void
    {
        Gate::authorize('hak_akses.kelola');
        $role = Role::findOrFail($id);

        try {
            $manager->delete($role, auth()->user());
        } catch (ValidationException $e) {
            $this->addError('role', $e->getMessage());

            return;
        }

        if ($this->roleId === $id) {
            $this->roleId = Role::where('name', 'admin')->value('id');
            $this->loadMatrix();
        }
        $this->toast('Peran '.$role->display_name.' dihapus.');
    }

    private function role(): Role
    {
        return Role::findOrFail($this->roleId);
    }

    private function loadMatrix(): void
    {
        $granted = $this->roleId ? $this->role()->permissions()->pluck('name')->all() : [];

        $this->matrix = [];
        foreach (config('hak_akses.modul') as $module => $definition) {
            foreach (array_keys($definition['aksi']) as $action) {
                $this->matrix["{$module}:{$action}"] = in_array("{$module}.{$action}", $granted, true);
            }
        }
    }

    public function render()
    {
        $roles = Role::withCount(['users', 'permissions'])->get()
            ->sortBy(fn (Role $role) => [$role->is_system ? 0 : 1, array_search($role->name, array_keys(config('hak_akses.peran_bawaan')), true), $role->display_name]);

        return view('livewire.admin.roles', [
            'roles' => $roles->values(),
            'selected' => $roles->firstWhere('id', $this->roleId),
            'modules' => collect(config('hak_akses.modul'))->groupBy('grup', preserveKeys: true),
            'groups' => config('hak_akses.grup'),
            'actions' => config('hak_akses.aksi'),
            'canManage' => auth()->user()->can('hak_akses.kelola'),
        ]);
    }
}
