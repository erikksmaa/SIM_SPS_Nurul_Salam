<?php

namespace App\Livewire\Concerns;

use App\Models\ClassGroup;

/**
 * Guru hanya mengakses kelompok yang diampu (aturan data, dikunci di kode); peran lain melihat semua.
 * Hak menulis memakai izin dari matriks: komponen menentukan izinnya lewat writePermission().
 */
trait ScopesTeacherGroups
{
    protected function accessibleGroups()
    {
        $user = auth()->user();

        return $user->isLimitedToTaughtGroups()
            ? $user->teachingGroups()->orderBy('age_min')->get()
            : ClassGroup::where('is_active', true)->orderBy('age_min')->get();
    }

    /** Izin menulis untuk halaman ini, mis. 'observasi.kelola'. */
    abstract protected function writePermission(): string;

    protected function canWrite(): bool
    {
        return auth()->user()->can($this->writePermission());
    }

    protected function ensureGroupAccess(?int $groupId): void
    {
        abort_unless($groupId && $this->accessibleGroups()->contains('id', $groupId), 403);
    }
}
