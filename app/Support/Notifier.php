<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class Notifier
{
    /** Kirim notifikasi ke semua user aktif dengan role tertentu */
    public static function roles(array $roles, string $title, string $body, ?string $url = null, string $icon = 'bell'): void
    {
        $users = User::whereIn('role', $roles)->where('is_active', true)->get();
        static::send($users, $title, $body, $url, $icon);
    }

    public static function users(iterable $users, string $title, string $body, ?string $url = null, string $icon = 'bell', bool $mail = false): void
    {
        static::send(collect($users)->filter(), $title, $body, $url, $icon, $mail);
    }

    protected static function send(Collection $users, string $title, string $body, ?string $url, string $icon, bool $mail = false): void
    {
        if ($users->isEmpty()) {
            return;
        }

        // Jangan kirim notifikasi ke pelaku aksi itu sendiri
        $users = $users->reject(fn ($u) => $u->id === auth()->id());

        Notification::send($users, new SystemNotification($title, $body, $url, $icon, $mail));
    }
}
