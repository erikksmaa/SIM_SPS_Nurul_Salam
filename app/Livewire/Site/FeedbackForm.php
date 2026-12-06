<?php

namespace App\Livewire\Site;

use App\Models\FeedbackTicket;
use App\Models\User;
use App\Services\MediaService;
use App\Support\Notifier;
use App\Support\UploadPreview;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Formulir saran, pengaduan, atau apresiasi dari website. Pengirim boleh anonim;
 * setelah terkirim mendapat kode tiket untuk mengecek tanggapan sekolah.
 */
#[Layout('components.layouts.public', ['description' => 'Kirim saran, pengaduan, atau apresiasi untuk sekolah dan pantau tanggapannya dengan kode tiket.'])]
#[Title('Saran & Pengaduan')]
class FeedbackForm extends Component
{
    use WithFileUploads;

    public string $category = 'saran';

    public bool $anonymous = false;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $message = '';

    public $photo;

    #[Locked]
    public ?string $ticketCode = null;

    public function send(): void
    {
        $this->validate([
            'category' => 'required|in:'.implode(',', array_keys(FeedbackTicket::CATEGORIES)),
            'name' => $this->anonymous ? 'nullable' : 'required|string|max:100',
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\s\-()]{8,}$/'],
            'email' => 'nullable|email|max:100',
            'message' => 'required|string|min:15|max:3000',
            'photo' => ['nullable', 'image', 'mimes:'.UploadPreview::BROWSER_IMAGE_MIMES, 'max:5120', MediaService::rule()],
        ], [], ['category' => 'jenis', 'name' => 'nama', 'phone' => 'nomor HP/WhatsApp', 'message' => 'isi pesan', 'photo' => 'lampiran gambar']);

        $key = 'feedback:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('message', 'Terlalu banyak kiriman. Coba lagi dalam beberapa menit.');

            return;
        }
        RateLimiter::hit($key, 600);

        $ticket = FeedbackTicket::create([
            'code' => FeedbackTicket::generateCode(),
            'category' => $this->category,
            'is_anonymous' => $this->anonymous,
            'name' => $this->anonymous ? null : trim($this->name),
            'phone' => $this->anonymous ? null : trim($this->phone),
            'phone_last4' => FeedbackTicket::lastDigits($this->phone),
            'email' => $this->anonymous ? null : ($this->email ?: null),
            'message' => trim($this->message),
            'attachment' => $this->photo ? app(MediaService::class)->store($this->photo, 'feedback', 'local', 'photo', 'photo') : null,
        ]);

        $recipients = User::permission('pengaduan.lihat')->where('is_active', true)->get();
        Notifier::users($recipients, $ticket->category_label.' baru dari website', "Tiket {$ticket->code}: ".str($ticket->message)->limit(80), route('cms.feedback'), 'messages-square');

        $this->reset(['name', 'phone', 'email', 'message', 'photo', 'anonymous']);
        $this->ticketCode = $ticket->code;
    }

    public function startOver(): void
    {
        $this->ticketCode = null;
    }

    public function render()
    {
        return view('livewire.site.feedback-form');
    }
}
