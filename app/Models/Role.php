<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Peran pengguna (matriks peran × izin). Peran bawaan (`is_system`) tidak bisa dihapus;
 * peran portal (`wali`) tidak punya izin back office.
 */
class Role extends SpatieRole
{
    use LogsActivity;

    protected $casts = ['is_system' => 'boolean'];

    public function isPortalRole(): bool
    {
        return $this->name === config('hak_akses.peran_portal');
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->label ?: $this->name;
    }

    public function activityLabel(): string
    {
        return 'peran '.$this->display_name;
    }
}
