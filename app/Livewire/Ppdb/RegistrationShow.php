<?php

namespace App\Livewire\Ppdb;

use App\Livewire\Concerns\Toasts;
use App\Models\ClassGroup;
use App\Models\PpdbRegistration;
use App\Services\PpdbService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class RegistrationShow extends Component
{
    use Toasts;

    public PpdbRegistration $registration;

    public string $revisionNote = '';

    public ?string $interviewAt = null;

    public string $decisionNote = '';

    public ?int $classGroupId = null;

    public ?array $account = null;

    public function mount(PpdbRegistration $registration): void
    {
        $this->registration = $registration;
        $this->interviewAt = $registration->interview_at?->format('Y-m-d\TH:i');
        $this->classGroupId = ClassGroup::where('name', $registration->preferred_group)->value('id');
    }

    public function setDocumentStatus(int $docId, string $status): void
    {
        Gate::authorize('kelola-ppdb');
        $this->registration->documents()->whereKey($docId)->update(['status' => $status]);
    }

    public function verify(): void
    {
        $service = app(PpdbService::class);
        Gate::authorize('kelola-ppdb');
        $this->validate(['interviewAt' => 'nullable|date|after:now'], [], ['interviewAt' => 'jadwal observasi']);
        $service->verify($this->registration, $this->interviewAt ?: null);
        $this->toast('Pendaftar diverifikasi dan diteruskan ke kepala sekolah.');
    }

    public function requestRevision(): void
    {
        $service = app(PpdbService::class);
        Gate::authorize('kelola-ppdb');
        $this->validate(['revisionNote' => 'required|string|min:5|max:500'], [], ['revisionNote' => 'catatan perbaikan']);
        $service->requestRevision($this->registration, $this->revisionNote);
        $this->revisionNote = '';
        $this->toast('Permintaan perbaikan dikirim. Calon wali dapat melihatnya di halaman cek status.');
    }

    public function decide(string $decision): void
    {
        $service = app(PpdbService::class);
        Gate::authorize('putuskan-ppdb');
        abort_unless(in_array($decision, ['accepted', 'waitlisted', 'rejected'], true), 422);
        abort_unless(in_array($this->registration->status, ['verified', 'interview', 'waitlisted'], true), 422);

        if ($decision === 'accepted' && $this->registration->period->remaining_quota <= 0) {
            $this->toast('Kuota periode ini sudah penuh.', 'error');

            return;
        }

        $service->decide($this->registration, $decision, $this->decisionNote ?: null);
        $this->toast('Keputusan disimpan.');
    }

    public function markReenrolled(): void
    {
        Gate::authorize('kelola-ppdb');
        abort_unless($this->registration->status === 'accepted', 422);
        $this->registration->update(['status' => 'reenrolled']);
        $this->toast('Ditandai sudah daftar ulang.');
    }

    public function convert(): void
    {
        $service = app(PpdbService::class);
        Gate::authorize('kelola-ppdb');
        abort_unless(in_array($this->registration->status, ['accepted', 'reenrolled'], true), 422);
        $this->validate(['classGroupId' => 'required|exists:class_groups,id'], [], ['classGroupId' => 'kelompok']);

        $result = $service->convert($this->registration, $this->classGroupId);

        $this->account = [
            'email' => $result['user']->email,
            'password' => $result['password'],
            'student_id' => $result['student']->id,
        ];
        $this->toast($result['student']->name.' kini menjadi peserta didik aktif.');
    }

    public function render()
    {
        $this->registration->load(['period', 'documents', 'invoices', 'verifier', 'decider']);

        return view('livewire.ppdb.registration-show', [
            'groups' => ClassGroup::where('is_active', true)->withCount('students')->orderBy('age_min')->get(),
        ])->title($this->registration->child_name.' — PPDB');
    }
}
