<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Satu kelas notifikasi untuk semua kejadian sistem.
 * Disimpan ke database (lonceng notifikasi) dan opsional dikirim via email.
 */
class SystemNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $body,
        public ?string $url = null,
        public string $icon = 'bell',
        public bool $mail = false,
    ) {}

    public function via(object $notifiable): array
    {
        return $this->mail && $notifiable->email ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->title.' — '.setting('school_name', config('app.name')))
            ->greeting('Assalamu\'alaikum, '.$notifiable->name)
            ->line($this->body);

        if ($this->url) {
            $message->action('Lihat Detail', $this->url);
        }

        return $message->salutation('Salam hangat, '.setting('school_name', config('app.name')));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'icon' => $this->icon,
        ];
    }
}
