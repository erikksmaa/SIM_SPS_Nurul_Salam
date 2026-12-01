<?php

namespace App\Services;

use App\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Menyelaraskan tabel peran & izin dengan config/hak_akses.php.
 *
 * - Peran bawaan dibuat bila belum ada dan ditandai `is_system`.
 * - Izin `<modul>.<aksi>` dibuat bila belum ada; izin yang BARU dibuat langsung diberikan
 *   ke peran bawaan sesuai daftar di config. Izin yang sudah ada tidak diubah, sehingga
 *   pengaturan admin di halaman matriks tidak tertimpa.
 * - Izin yang ada di database tetapi tidak lagi di config hanya dilaporkan, tidak dihapus.
 */
class AccessSyncService
{
    /**
     * @return array{created: list<string>, orphaned: list<string>}
     */
    public function sync(): array
    {
        $created = [];

        Role::withoutEvents(function () use (&$created) {
            $roles = collect(config('hak_akses.peran_bawaan'))->mapWithKeys(function (string $label, string $name) {
                $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web'], ['label' => $label]);
                $role->forceFill(['is_system' => true, 'label' => $role->label ?: $label])->save();

                return [$name => $role];
            });

            foreach ($this->definitions() as $permissionName => $defaultRoles) {
                $permission = Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);

                if ($permission->wasRecentlyCreated) {
                    $created[] = $permissionName;
                    foreach ($defaultRoles as $roleName) {
                        $roles[$roleName]?->givePermissionTo($permission);
                    }
                }
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return [
            'created' => $created,
            'orphaned' => Permission::whereNotIn('name', array_keys($this->definitions()))->pluck('name')->all(),
        ];
    }

    /**
     * Semua izin dari config beserta peran bawaan yang mendapatkannya.
     *
     * @return array<string, list<string>>
     */
    public function definitions(): array
    {
        $definitions = [];

        foreach (config('hak_akses.modul') as $module => $definition) {
            foreach ($definition['aksi'] as $action => $roles) {
                $definitions["{$module}.{$action}"] = $roles;
            }
        }

        return $definitions;
    }
}
