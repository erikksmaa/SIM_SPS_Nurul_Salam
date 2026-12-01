<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

/**
 * Perubahan peran & izin dengan aturan yang dikunci di kode:
 * - peran portal orang tua (wali) tidak punya izin back office dan tidak bisa digabung dengan peran lain;
 * - peran bawaan tidak bisa dihapus;
 * - pengguna tidak bisa mencabut izin pengguna.* / hak_akses.* dari dirinya sendiri.
 * Setiap perubahan dicatat di audit (nilai lama → baru).
 */
class RoleManager
{
    /**
     * @param  list<string>  $permissions
     */
    public function updatePermissions(Role $role, array $permissions, User $actor): void
    {
        $this->ensureNotPortal($role, 'Peran orang tua/wali hanya untuk portal dan tidak memiliki izin back office.');

        $valid = array_keys(app(AccessSyncService::class)->definitions());
        $new = collect($permissions)->intersect($valid)->unique()->sort()->values()->all();
        $old = $role->permissions()->pluck('name')->sort()->values()->all();

        if ($new === $old) {
            return;
        }

        $this->guarded($actor, function () use ($role, $new) {
            $role->syncPermissions($new);
        });

        ActivityLog::record('updated', $role, [
            'old' => ['izin' => $old],
            'new' => ['izin' => $new],
            'ditambah' => array_values(array_diff($new, $old)),
            'dicabut' => array_values(array_diff($old, $new)),
        ], 'Mengubah hak akses '.$role->activityLabel());
    }

    /**
     * Membuat peran custom (opsional menyalin izin dari peran lain).
     */
    public function create(string $label, ?string $description = null, ?Role $copyFrom = null): Role
    {
        if ($copyFrom) {
            $this->ensureNotPortal($copyFrom, 'Peran orang tua/wali tidak bisa disalin menjadi peran pegawai.');
        }

        $role = DB::transaction(function () use ($label, $description, $copyFrom) {
            $role = Role::create([
                'name' => $this->uniqueName($label),
                'guard_name' => 'web',
                'label' => $label,
                'description' => $description,
                'is_system' => false,
            ]);

            if ($copyFrom) {
                $role->syncPermissions($copyFrom->permissions);
                ActivityLog::record('created', $role, [
                    'disalin_dari' => $copyFrom->name,
                    'new' => ['izin' => $copyFrom->permissions->pluck('name')->sort()->values()->all()],
                ], 'Menyalin '.$copyFrom->activityLabel().' menjadi '.$role->activityLabel());
            }

            return $role;
        });

        $this->flush();

        return $role;
    }

    public function delete(Role $role, User $actor): void
    {
        if ($role->is_system) {
            throw ValidationException::withMessages(['role' => 'Peran bawaan tidak bisa dihapus.']);
        }

        $this->guarded($actor, fn () => $role->delete());
    }

    /**
     * Mengatur peran seorang pengguna (bisa lebih dari satu, kecuali peran wali yang berdiri sendiri).
     *
     * @param  list<string>  $roleNames
     */
    public function syncUserRoles(User $user, array $roleNames, User $actor): void
    {
        $roleNames = array_values(array_unique($roleNames));
        $portal = config('hak_akses.peran_portal');

        if ($roleNames === []) {
            throw ValidationException::withMessages(['form.roles' => 'Pilih minimal satu peran.']);
        }

        if (in_array($portal, $roleNames, true) && count($roleNames) > 1) {
            throw ValidationException::withMessages(['form.roles' => 'Peran orang tua/wali tidak bisa digabung dengan peran pegawai. Gunakan akun terpisah.']);
        }

        $old = $user->roles()->pluck('name')->sort()->values()->all();
        $new = collect($roleNames)->sort()->values()->all();

        if ($old === $new) {
            return;
        }

        $this->guarded($actor, fn () => $user->syncRoles($roleNames));

        ActivityLog::record('updated', $user, [
            'old' => ['peran' => $old],
            'new' => ['peran' => $new],
        ], 'Mengubah peran '.$user->name);
    }

    /**
     * Menjalankan perubahan dalam transaksi lalu memastikan pelaku masih memegang izin yang
     * tidak boleh dicabut dari dirinya sendiri; jika tidak, perubahan dibatalkan.
     */
    private function guarded(User $actor, Closure $change): void
    {
        $before = $this->lockedPermissionsOf($actor);

        try {
            DB::transaction(function () use ($actor, $change, $before) {
                $change();
                $this->flush();

                $lost = $before->diff($this->lockedPermissionsOf($actor))->values();

                if ($lost->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'role' => 'Perubahan dibatalkan: Anda tidak bisa mencabut izin '.$lost->implode(', ').' dari akun sendiri.',
                    ]);
                }
            });
        } finally {
            $this->flush();
        }
    }

    /**
     * Izin terkunci yang saat ini dipegang pengguna (dibaca ulang dari database, bukan dari cache relasi).
     *
     * @return Collection<int, string>
     */
    private function lockedPermissionsOf(User $user): Collection
    {
        $fresh = User::with('roles.permissions')->findOrFail($user->id);

        return collect(config('hak_akses.izin_terkunci_diri_sendiri'))
            ->filter(fn (string $permission) => $fresh->hasPermissionTo($permission))
            ->values();
    }

    private function ensureNotPortal(Role $role, string $message): void
    {
        if ($role->isPortalRole()) {
            throw ValidationException::withMessages(['role' => $message]);
        }
    }

    private function uniqueName(string $label): string
    {
        $base = Str::slug($label, '_') ?: 'peran';
        $name = $base;
        $i = 2;

        while (Role::where('name', $name)->exists() || array_key_exists($name, config('hak_akses.peran_bawaan'))) {
            $name = $base.'_'.$i++;
        }

        return $name;
    }

    private function flush(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
