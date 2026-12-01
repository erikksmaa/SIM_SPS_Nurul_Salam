<?php

namespace App\Livewire\Ppdb;

use App\Models\PpdbRegistration;
use App\Services\MediaService;
use App\Support\Notifier;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Calon wali memantau status pendaftaran & memperbaiki dokumen bila diminta */
#[Layout('components.layouts.public')]
#[Title('Status Pendaftaran')]
class Status extends Component
{
    use WithFileUploads;

    #[Url(as: 'nomor')]
    public string $number = '';

    public string $code = '';

    #[Locked]
    public ?int $registrationId = null;

    public array $uploads = [];

    public function check(): void
    {
        $this->validate(['number' => 'required', 'code' => 'required'], [], ['number' => 'nomor pendaftaran', 'code' => 'kode akses']);

        $key = 'ppdb-status:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('code', 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.');

            return;
        }
        RateLimiter::hit($key, 300);

        $registration = PpdbRegistration::where('registration_number', trim($this->number))
            ->where('access_code', strtoupper(trim($this->code)))
            ->first();

        if (! $registration) {
            $this->addError('code', 'Nomor pendaftaran atau kode akses tidak cocok.');

            return;
        }

        $this->registrationId = $registration->id;
    }

    public function resubmit(): void
    {
        $registration = PpdbRegistration::findOrFail($this->registrationId);
        abort_unless($registration->status === 'revision', 403);

        $this->validate(['uploads.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048', MediaService::rule()]]);

        foreach (array_filter($this->uploads) as $type => $file) {
            foreach ($registration->documents()->where('type', $type)->get() as $old) {
                Storage::disk('local')->delete($old->path);
                $old->delete();
            }
            $registration->documents()->create([
                'type' => $type,
                'path' => app(MediaService::class)->store($file, "ppdb/{$registration->id}", 'local', 'document', "uploads.{$type}"),
                'original_name' => $file->getClientOriginalName(),
            ]);
        }

        $registration->update(['status' => 'submitted']);
        $this->uploads = [];

        Notifier::roles(['tu'], 'Perbaikan dokumen PPDB', "{$registration->child_name} telah mengunggah perbaikan dokumen.",
            route('ppdb.registrations.show', $registration), 'file-check');

        $this->dispatch('toast', message: 'Perbaikan terkirim. TU akan memeriksa kembali dokumen Anda.');
    }

    public function resetCheck(): void
    {
        $this->reset(['registrationId', 'code', 'uploads']);
    }

    public function render()
    {
        return view('livewire.ppdb.status', [
            'registration' => $this->registrationId
                ? PpdbRegistration::with(['period', 'documents', 'invoices'])->find($this->registrationId)
                : null,
        ]);
    }
}
