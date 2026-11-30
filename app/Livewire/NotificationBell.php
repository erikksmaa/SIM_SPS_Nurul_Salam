<?php

namespace App\Livewire;

use Livewire\Component;

/** Lonceng notifikasi di topbar — diperbarui otomatis tiap 30 detik */
class NotificationBell extends Component
{
    public function markAsRead(string $id): void
    {
        $notification = auth()->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        if ($url = $notification->data['url'] ?? null) {
            $this->redirect($url, navigate: true);
        }
    }

    public function markAllAsRead(): void
    {
        auth()->user()->unreadNotifications->markAsRead();
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.notification-bell', [
            'unread' => $user->unreadNotifications()->count(),
            'items' => $user->notifications()->latest()->take(8)->get(),
        ]);
    }
}
