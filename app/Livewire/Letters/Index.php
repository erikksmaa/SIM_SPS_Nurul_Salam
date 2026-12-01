<?php

namespace App\Livewire\Letters;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\ActivityLog;
use App\Models\Letter;
use App\Models\LetterRequest;
use App\Models\Student;
use App\Models\User;
use App\Services\LetterService;
use App\Support\Notifier;
use App\Support\Numbering;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Surat keluar, agenda surat masuk + disposisi, dan pengajuan surat dari wali */
#[Layout('components.layouts.app')]
#[Title('Surat & Dokumen')]
class Index extends Component
{
    use Toasts, WithDataTable, WithFileUploads;

    #[Url]
    public string $tab = 'keluar';

    public bool $showForm = false;

    public bool $showIncoming = false;

    public bool $showDispose = false;

    public ?int $editingId = null;

    public array $form = [];

    public array $incoming = [];

    public array $dispose = [];

    public $attachment;

    public array $reviewNotes = [];

    public array $rejectNotes = [];

    public function mount(): void
    {
        $user = auth()->user();
        if (! $user->can('surat.kelola') && ! $user->can('surat.setujui')) {
            $this->tab = 'disposisi';
        }
    }

    /** Status & jenis berbeda per tab, jadi dikosongkan saat pindah tab. */
    public function updatedTab(): void
    {
        $this->filter['status'] = '';
        $this->filter['jenis'] = '';
        $this->resetPage();
    }

    protected function baseQuery(): Builder
    {
        $user = auth()->user();
        $isOffice = $user->can('surat.kelola') || $user->can('surat.setujui');

        $query = match ($this->tab) {
            'masuk' => Letter::incoming()->with('dispositionUser'),
            'disposisi' => Letter::incoming()->with('dispositionUser')->where('disposed_to', $user->id),
            default => Letter::outgoing()->with(['student', 'creator', 'approver']),
        };

        return $query->when(! $isOffice && $this->tab !== 'disposisi', fn ($q) => $q->whereRaw('1 = 0'));
    }

    protected function filters(): array
    {
        $incoming = in_array($this->tab, ['masuk', 'disposisi'], true);

        return [
            Filter::search('cari', ['subject', 'number', 'counterpart'], 'Perihal / nomor / pihak...'),
            Filter::select('status', 'Status', collect(Letter::STATUSES)
                ->only($incoming ? ['received', 'disposed', 'done'] : ['draft', 'submitted', 'revision', 'issued'])
                ->map(fn ($status) => $status[0])),
            Filter::select('jenis', 'Jenis', $incoming ? Letter::INCOMING_TYPES : collect(Letter::TYPES)->map(fn ($type) => $type['label']), 'type'),
            Filter::dateRange('tanggal', 'Tanggal surat', 'letter_date'),
        ];
    }

    protected function sortable(): array
    {
        return ['letter_date' => 'Tanggal surat', 'number' => 'Nomor', 'subject' => 'Perihal'];
    }

    protected function defaultSort(): array
    {
        return ['letter_date', 'desc'];
    }

    // -------------------------------------------------------- Surat keluar

    public function create(?int $requestId = null): void
    {
        Gate::authorize('surat.kelola');
        $this->resetValidation();
        $this->editingId = null;
        $this->attachment = null;

        $request = $requestId ? LetterRequest::with('student')->findOrFail($requestId) : null;
        $type = $request?->type ?? 'keterangan_aktif';

        $this->form = [
            'type' => $type,
            'student_id' => $request?->student_id,
            'letter_request_id' => $request?->id,
            'purpose' => $request?->purpose ?? '',
            'subject' => Letter::TYPES[$type]['label'].($request ? ' a.n. '.$request->student->name : ''),
            'counterpart' => $request ? 'Orang tua/wali '.$request->student->name : '',
            'letter_date' => today()->toDateString(),
            'body' => Letter::fillTemplate($type, $request?->student, $request?->purpose ?? ''),
        ];

        if ($request?->status === 'pending') {
            $request->update(['status' => 'processing']);
        }
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('surat.kelola');
        $letter = Letter::outgoing()->findOrFail($id);
        abort_if($letter->isLocked(), 422, 'Surat yang sudah diajukan atau terbit tidak dapat diubah.');

        $this->resetValidation();
        $this->editingId = $letter->id;
        $this->attachment = null;
        $this->form = $letter->only(['type', 'student_id', 'letter_request_id', 'subject', 'counterpart', 'body']) + [
            'letter_date' => $letter->letter_date->toDateString(),
            'purpose' => '',
        ];
        $this->showForm = true;
    }

    /** Isi ulang isi surat dari templat ketika jenis/anak/keperluan diganti */
    public function applyTemplate(): void
    {
        $student = ! empty($this->form['student_id']) ? Student::find($this->form['student_id']) : null;
        $this->form['body'] = Letter::fillTemplate($this->form['type'] ?? 'lainnya', $student, $this->form['purpose'] ?? '');
        if (empty($this->form['subject']) || ! $this->editingId) {
            $this->form['subject'] = (Letter::TYPES[$this->form['type']]['label'] ?? 'Surat').($student ? ' a.n. '.$student->name : '');
        }
    }

    public function save(bool $submit = false): void
    {
        Gate::authorize('surat.kelola');
        $needsStudent = Letter::TYPES[$this->form['type'] ?? '']['student'] ?? false;

        $data = $this->validate([
            'form.type' => 'required|in:'.implode(',', array_keys(Letter::TYPES)),
            'form.student_id' => ($needsStudent ? 'required' : 'nullable').'|exists:students,id',
            'form.subject' => 'required|string|max:255',
            'form.counterpart' => 'nullable|string|max:255',
            'form.letter_date' => 'required|date',
            'form.body' => 'required|string|max:20000',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ], [], ['form.student_id' => 'peserta didik', 'form.subject' => 'perihal', 'form.body' => 'isi surat'])['form'];

        $payload = collect($data)->only(['type', 'student_id', 'subject', 'counterpart', 'letter_date', 'body'])->all()
            + ['letter_request_id' => $this->form['letter_request_id'] ?? null];

        if ($this->attachment) {
            $payload['attachment'] = $this->attachment->store('letters', 'local');
        }

        $letter = $this->editingId
            ? tap(Letter::outgoing()->findOrFail($this->editingId), function (Letter $l) use ($payload) {
                abort_if($l->isLocked(), 422);
                $l->update($payload);
            })
            : Letter::create($payload + ['direction' => 'out', 'status' => 'draft', 'created_by' => auth()->id()]);

        if ($submit) {
            app(LetterService::class)->submit($letter);
        }

        $this->showForm = false;
        $this->toast($submit ? 'Surat diajukan ke kepala sekolah.' : 'Draf surat disimpan.');
    }

    public function submit(int $id): void
    {
        Gate::authorize('surat.kelola');
        app(LetterService::class)->submit(Letter::findOrFail($id));
        $this->toast('Surat diajukan ke kepala sekolah.');
    }

    public function approve(int $id): void
    {
        Gate::authorize('surat.setujui');
        app(LetterService::class)->issue(Letter::with(['request.requester', 'student'])->findOrFail($id));
        $this->toast('Surat disahkan dan nomor surat terbit.');
    }

    public function revise(int $id): void
    {
        Gate::authorize('surat.setujui');
        $note = trim($this->reviewNotes[$id] ?? '');
        if ($note === '') {
            $this->addError('reviewNotes.'.$id, 'Tuliskan catatan revisi.');

            return;
        }
        app(LetterService::class)->requestRevision(Letter::with('creator')->findOrFail($id), $note);
        $this->toast('Surat dikembalikan untuk revisi.');
    }

    public function delete(int $id): void
    {
        Gate::authorize('surat.kelola');
        $letter = Letter::findOrFail($id);
        abort_if($letter->status === 'issued', 422, 'Surat yang sudah terbit tidak dapat dihapus.');
        $letter->request?->update(['status' => 'pending']);
        $letter->delete();
        $this->toast('Surat dihapus.');
    }

    // -------------------------------------------------------- Surat masuk

    public function createIncoming(): void
    {
        Gate::authorize('surat.kelola');
        $this->resetValidation();
        $this->attachment = null;
        $this->incoming = ['type' => 'dinas', 'reference_number' => '', 'counterpart' => '', 'subject' => '', 'letter_date' => today()->toDateString(), 'received_at' => today()->toDateString(), 'body' => ''];
        $this->showIncoming = true;
    }

    public function saveIncoming(): void
    {
        Gate::authorize('surat.kelola');
        $data = $this->validate([
            'incoming.type' => 'required|in:'.implode(',', array_keys(Letter::INCOMING_TYPES)),
            'incoming.reference_number' => 'nullable|string|max:80',
            'incoming.counterpart' => 'required|string|max:255',
            'incoming.subject' => 'required|string|max:255',
            'incoming.letter_date' => 'required|date',
            'incoming.received_at' => 'required|date|after_or_equal:incoming.letter_date',
            'incoming.body' => 'nullable|string|max:5000',
            'attachment' => 'required|file|mimes:jpg,jpeg,png,pdf|max:8192',
        ], [], ['incoming.counterpart' => 'pengirim', 'incoming.subject' => 'perihal', 'attachment' => 'pindaian surat'])['incoming'];

        $letter = Letter::create($data + [
            'direction' => 'in',
            'number' => Numbering::incomingLetter(),
            'status' => 'received',
            'attachment' => $this->attachment->store('letters', 'local'),
            'created_by' => auth()->id(),
        ]);

        app(LetterService::class)->archive($letter, 'Surat masuk '.$letter->number);
        Notifier::roles(['kepsek'], 'Surat masuk baru', $letter->counterpart.': '.$letter->subject, route('letters.index', ['tab' => 'masuk']), 'mail');

        $this->showIncoming = false;
        $this->toast('Surat masuk dicatat dan diarsipkan.');
    }

    public function openDispose(int $id): void
    {
        Gate::authorize('surat.setujui');
        $this->resetValidation();
        $this->dispose = ['id' => $id, 'user_id' => '', 'note' => ''];
        $this->showDispose = true;
    }

    public function saveDispose(): void
    {
        Gate::authorize('surat.setujui');
        $data = $this->validate([
            'dispose.user_id' => 'required|exists:users,id',
            'dispose.note' => 'required|string|max:255',
        ], [], ['dispose.user_id' => 'tujuan disposisi', 'dispose.note' => 'instruksi'])['dispose'];

        $letter = Letter::incoming()->findOrFail($this->dispose['id']);
        $letter->update(['status' => 'disposed', 'disposed_to' => $data['user_id'], 'disposition_note' => $data['note']]);

        Notifier::users([User::find($data['user_id'])], 'Disposisi surat masuk', $letter->subject.' — '.$data['note'], route('letters.index', ['tab' => 'disposisi']), 'mail');

        $this->showDispose = false;
        $this->toast('Disposisi dikirim.');
    }

    public function markDone(int $id): void
    {
        $letter = Letter::incoming()->findOrFail($id);
        abort_unless($letter->disposed_to === auth()->id() || auth()->user()->can('surat.kelola') || auth()->user()->can('surat.setujui'), 403);
        $letter->update(['status' => 'done']);
        $this->toast('Disposisi ditandai selesai.');
    }

    // -------------------------------------------------------- Pengajuan wali

    public function rejectRequest(int $id): void
    {
        Gate::authorize('surat.kelola');
        $note = trim($this->rejectNotes[$id] ?? '');
        if ($note === '') {
            $this->addError('rejectNotes.'.$id, 'Tuliskan alasan penolakan.');

            return;
        }

        $request = LetterRequest::with('requester')->findOrFail($id);
        $request->update(['status' => 'rejected', 'response_note' => $note]);
        ActivityLog::record('rejected', $request);
        Notifier::users([$request->requester], 'Pengajuan surat ditolak', $request->type_label.' — '.$note, route('parent.letters'), 'mail');

        $this->toast('Pengajuan ditolak.');
    }

    public function render()
    {
        $user = auth()->user();
        $canManage = $user->can('surat.kelola');
        $isOffice = $canManage || $user->can('surat.setujui');

        return view('livewire.letters.index', [
            'letters' => $this->tab === 'permintaan' ? collect() : $this->rows(),
            'requests' => $isOffice ? LetterRequest::with(['student.classGroup', 'requester', 'letter'])->latest()->take(50)->get() : collect(),
            'pendingApproval' => $isOffice ? Letter::outgoing()->where('status', 'submitted')->count() : 0,
            'pendingRequests' => $isOffice ? LetterRequest::where('status', 'pending')->count() : 0,
            'students' => $canManage ? Student::active()->orderBy('name')->pluck('name', 'id') : collect(),
            'staff' => User::staff()->where('is_active', true)->orderBy('name')->get()->mapWithKeys(fn ($u) => [$u->id => $u->name.' — '.$u->role_label]),
            'canManage' => $canManage,
            'canApprove' => $user->can('surat.setujui'),
            'isOffice' => $isOffice,
        ]);
    }
}
