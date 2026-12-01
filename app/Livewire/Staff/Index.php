<?php

namespace App\Livewire\Staff;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Support\Exports\StaffCsv;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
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
    use WithDataTable;

    public const EMPLOYMENT_STATUSES = ['Honorer', 'GTY', 'Kontrak', 'PNS', 'PPPK', 'Relawan'];

    public bool $showForm = false;

    public ?int $editingId = null;

    public array $form = [];

    public ?string $newPassword = null;

    public function create(): void
    {
        Gate::authorize('pegawai.kelola');
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['name' => '', 'email' => '', 'phone' => '', 'role' => 'guru', 'nip' => '', 'position' => 'Guru Kelas', 'employment_status' => 'Honorer',
            'gender' => 'P', 'birth_place' => '', 'birth_date' => '', 'education' => '', 'address' => '', 'joined_at' => today()->toDateString(),
            'experience' => '', 'certificates' => '', 'trainings' => ''];
        $this->showForm = true;
    }

    public function edit(int $userId): void
    {
        Gate::authorize('pegawai.kelola');
        $this->resetValidation();
        $user = User::with('employee')->findOrFail($userId);
        $e = $user->employee ?? new Employee;
        $this->editingId = $userId;
        $this->form = [
            ...$user->only(['name', 'email', 'phone']),
            'role' => $user->primaryRole() ?? 'guru',
            ...collect($e->only(['nip', 'position', 'employment_status', 'gender', 'birth_place', 'education', 'address', 'experience', 'certificates', 'trainings']))->map(fn ($v) => $v ?? '')->all(),
            'birth_date' => $e->birth_date?->toDateString() ?? '',
            'joined_at' => $e->joined_at?->toDateString() ?? '',
        ];
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('pegawai.kelola');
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
            $userData = $f->only(['name', 'email', 'phone'])->all();

            if ($this->editingId) {
                $user = tap(User::findOrFail($this->editingId))->update($userData);
                // Pegawai berperan ganda diatur dari halaman Pengguna; di sini hanya peran tunggal yang diganti.
                if ($user->roles()->count() <= 1) {
                    $user->syncRoles([$f['role']]);
                }
            } else {
                $this->newPassword = Str::password(10, symbols: false);
                $user = User::create($userData + ['password' => Hash::make($this->newPassword), 'is_active' => true]);
                $user->assignRole($f['role']);
            }

            Employee::updateOrCreate(['user_id' => $user->id], $f->except(['name', 'email', 'phone', 'role'])->all());
        });

        $this->showForm = false;
        $this->toast($this->newPassword ? 'Pegawai ditambahkan. Kata sandi awal tampil di atas tabel.' : 'Data pegawai disimpan.');
    }

    protected function baseQuery(): Builder
    {
        return User::with(['employee', 'roles'])->whereHas('roles', fn ($q) => $q->whereNotIn('name', ['admin', 'wali']));
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['name', 'email', 'phone', 'employee.nip', 'employee.position'], 'Nama / email / NIP...'),
            Filter::select('peran', 'Peran', fn () => Role::whereNotIn('name', ['admin', 'wali'])->get()->mapWithKeys(fn (Role $r) => [$r->name => $r->display_name]),
                fn (Builder $q, string $role) => $q->whereHas('roles', fn ($r) => $r->where('name', $role))),
            Filter::select('kepegawaian', 'Status kepegawaian', array_combine(self::EMPLOYMENT_STATUSES, self::EMPLOYMENT_STATUSES),
                fn (Builder $q, string $status) => $q->whereHas('employee', fn ($e) => $e->where('employment_status', $status))),
            Filter::select('akun', 'Akun', ['1' => 'Aktif', '0' => 'Nonaktif'], 'is_active'),
        ];
    }

    protected function sortable(): array
    {
        return ['name' => 'Nama', 'mulai_bertugas' => 'Mulai bertugas', 'created_at' => 'Terbaru ditambahkan'];
    }

    protected function defaultSort(): array
    {
        return ['name', 'asc'];
    }

    protected function applySort(Builder $query, string $column, string $direction): void
    {
        if ($column === 'mulai_bertugas') {
            $query->orderBy(Employee::select('joined_at')->whereColumn('employees.user_id', 'users.id')->limit(1), $direction)->orderBy('users.id', $direction);

            return;
        }

        $query->orderBy($query->qualifyColumn($column), $direction)->orderBy('users.id', $direction);
    }

    protected function csvExport(): ?array
    {
        return [
            'name' => 'pegawai',
            'permission' => 'pegawai.ekspor',
            'headers' => StaffCsv::headers(),
            'rows' => fn () => $this->tableQuery()->with(StaffCsv::WITH)->lazy()->map(StaffCsv::row(...)),
        ];
    }

    public function render()
    {
        return view('livewire.staff.index', [
            'staff' => $this->rows(),
            'roles' => collect(User::ROLES)->only(['kepsek', 'guru', 'tu', 'bendahara'])->all(),
        ]);
    }
}
