<?php

namespace App\Livewire\Site;

use App\Models\FeedbackTicket;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Cek status tiket saran & pengaduan dengan kode tiket + 4 digit akhir nomor HP. */
#[Layout('components.layouts.public', ['noindex' => true, 'description' => 'Cek status dan tanggapan tiket saran & pengaduan.'])]
#[Title('Cek Tiket Pengaduan')]
class FeedbackCheck extends Component
{
    #[Url(as: 'kode')]
    public string $code = '';

    public string $last4 = '';

    #[Locked]
    public ?int $ticketId = null;

    public function check(): void
    {
        $this->validate(['code' => 'required|string|max:12', 'last4' => 'required|digits:4'], [], ['code' => 'kode tiket', 'last4' => '4 digit akhir nomor HP']);

        $key = 'feedback-check:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('last4', 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.');

            return;
        }
        RateLimiter::hit($key, 300);

        $ticket = FeedbackTicket::findForCheck($this->code, $this->last4);
        if (! $ticket) {
            $this->addError('last4', 'Kode tiket atau 4 digit nomor HP tidak cocok.');

            return;
        }

        $this->ticketId = $ticket->id;
    }

    public function again(): void
    {
        $this->reset(['ticketId', 'last4']);
    }

    public function render()
    {
        return view('livewire.site.feedback-check', [
            'ticket' => $this->ticketId ? FeedbackTicket::find($this->ticketId) : null,
        ]);
    }
}
