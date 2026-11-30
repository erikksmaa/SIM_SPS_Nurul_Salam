<?php

namespace App\Livewire;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Notifikasi')]
class Notifications extends Component
{
    use WithPagination;

    public function markAllAsRead(): void
    {
        auth()->user()->unreadNotifications->markAsRead();
    }

    public function render()
    {
        return view('livewire.notifications', [
            'notifications' => auth()->user()->notifications()->latest()->paginate(20),
        ]);
    }
}
