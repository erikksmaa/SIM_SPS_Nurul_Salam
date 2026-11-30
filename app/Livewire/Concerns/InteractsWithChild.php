<?php

namespace App\Livewire\Concerns;

use App\Models\Student;

/**
 * Satu akun wali bisa terhubung ke beberapa anak.
 * Anak yang sedang dipilih disimpan di sesi dan selalu divalidasi kepemilikannya.
 */
trait InteractsWithChild
{
    protected function children()
    {
        return auth()->user()->children()->with('classGroup')->orderBy('birth_date')->get();
    }

    protected function child(): ?Student
    {
        $children = $this->children();

        return $children->firstWhere('id', session('active_child_id')) ?? $children->first();
    }
}
