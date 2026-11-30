<?php

namespace App\Livewire\Site;

use App\Models\Inquiry;
use App\Support\Notifier;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Validate;
use Livewire\Component;

/** Formulir pertanyaan calon orang tua / pengunjung */
class ContactForm extends Component
{
    #[Validate('required|string|max:100', as: 'nama')]
    public string $name = '';

    #[Validate('required|string|max:30', as: 'nomor WhatsApp')]
    public string $phone = '';

    #[Validate('nullable|email|max:100')]
    public string $email = '';

    #[Validate('required|string|max:120', as: 'perihal')]
    public string $subject = 'Informasi pendaftaran';

    #[Validate('required|string|min:10|max:2000', as: 'pesan')]
    public string $message = '';

    public bool $sent = false;

    public function send(): void
    {
        $key = 'contact:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('message', 'Terlalu banyak pesan. Coba lagi dalam beberapa menit.');

            return;
        }
        RateLimiter::hit($key, 600);

        $inquiry = Inquiry::create($this->validate());

        Notifier::roles(['tu', 'admin'], 'Pesan baru dari website', "{$inquiry->name}: {$inquiry->subject}", route('cms.inquiries'), 'inbox');

        $this->reset();
        $this->sent = true;
    }

    public function render()
    {
        return view('livewire.site.contact-form');
    }
}
