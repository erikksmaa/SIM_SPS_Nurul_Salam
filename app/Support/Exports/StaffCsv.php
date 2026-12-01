<?php

namespace App\Support\Exports;

use App\Models\User;

/** Kolom CSV data kepegawaian. */
class StaffCsv
{
    public const WITH = ['employee', 'roles'];

    /**
     * @return list<string>
     */
    public static function headers(): array
    {
        return ['NIP/NUPTK', 'Nama', 'Peran', 'Jabatan', 'Status kepegawaian', 'L/P', 'Pendidikan', 'Mulai bertugas', 'Email', 'HP', 'Akun'];
    }

    /**
     * @return list<mixed>
     */
    public static function row(User $u): array
    {
        return [
            $u->employee?->nip, $u->name, $u->role_label, $u->employee?->position, $u->employee?->employment_status, $u->employee?->gender,
            $u->employee?->education, $u->employee?->joined_at?->format('Y-m-d'), $u->email, $u->phone, $u->is_active ? 'Aktif' : 'Nonaktif',
        ];
    }
}
