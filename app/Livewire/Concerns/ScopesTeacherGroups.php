<?php

namespace App\Livewire\Concerns;

use App\Models\ClassGroup;

/** Guru hanya mengakses kelompok yang diampu; kepala sekolah melihat semua (read-only) */
trait ScopesTeacherGroups
{
    protected function accessibleGroups()
    {
        $user = auth()->user();

        return $user->hasRole('guru')
            ? $user->teachingGroups()->orderBy('age_min')->get()
            : ClassGroup::where('is_active', true)->orderBy('age_min')->get();
    }

    protected function canWrite(): bool
    {
        return auth()->user()->hasRole('guru');
    }

    protected function ensureGroupAccess(?int $groupId): void
    {
        abort_unless($groupId && $this->accessibleGroups()->contains('id', $groupId), 403);
    }
}
