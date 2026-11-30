<?php

namespace App\Livewire\Concerns;

trait Toasts
{
    /** Tampilkan toast di halaman yang sama */
    protected function toast(string $message, string $type = 'success'): void
    {
        $this->dispatch('toast', message: $message, type: $type);
    }

    /** Toast yang ditampilkan setelah redirect */
    protected function flashToast(string $message, string $type = 'success'): void
    {
        session()->flash('toast', ['message' => $message, 'type' => $type]);
    }
}
