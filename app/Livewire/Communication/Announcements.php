<?php

namespace App\Livewire\Communication;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\ClassGroup;
use App\Models\User;
use App\Support\Notifier;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Pengumuman sekolah, kelompok, dan darurat dengan konfirmasi baca */
#[Layout('components.layouts.app')]
#[Title('Pengumuman')]
class Announcements extends Component
{
    use Toasts, WithDataTable;

    public bool $showForm = false;

    public array $form = [];

    public ?int $openId = null;

    public function create(): void
    {
        Gate::authorize('pengumuman.kelola');
        $this->resetValidation();
        $user = auth()->user();
        $this->form = ['title' => '', 'body' => '', 'audience' => $user->isLimitedToTaughtGroups() ? 'kelompok' : 'semua', 'class_group_id' => $user->teachingGroups()->value('id'),
            'is_urgent' => false, 'is_public' => false, 'published_at' => now()->format('Y-m-d\TH:i')];
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('pengumuman.kelola');
        $user = auth()->user();
        $data = $this->validate([
            'form.title' => 'required|string|max:150',
            'form.body' => 'required|string|max:5000',
            'form.audience' => 'required|in:'.implode(',', array_keys(Announcement::AUDIENCES)),
            'form.class_group_id' => 'required_if:form.audience,kelompok|nullable|exists:class_groups,id',
            'form.is_urgent' => 'boolean',
            'form.is_public' => 'boolean',
            'form.published_at' => 'required|date',
        ], [], ['form.title' => 'judul', 'form.body' => 'isi pengumuman', 'form.class_group_id' => 'kelompok'])['form'];

        // Guru hanya boleh mengumumkan ke kelompok yang diampu
        if ($user->isLimitedToTaughtGroups()) {
            abort_unless($data['audience'] === 'kelompok' && $user->teachingGroups()->whereKey($data['class_group_id'])->exists(), 403);
        }

        $a = Announcement::create($data + ['created_by' => $user->id, 'class_group_id' => $data['audience'] === 'kelompok' ? $data['class_group_id'] : null]);

        // Notifikasi segera jika waktu terbit sekarang
        if ($a->published_at <= now()) {
            $recipients = match ($a->audience) {
                'pegawai' => User::staff()->where('is_active', true)->get(),
                'orang_tua' => User::role('wali')->where('is_active', true)->get(),
                'kelompok' => User::whereHas('guardian.students', fn ($q) => $q->where('class_group_id', $a->class_group_id)->where('status', 'aktif'))->get(),
                default => User::where('is_active', true)->get(),
            };
            Notifier::users($recipients, ($a->is_urgent ? 'Penting: ' : 'Pengumuman: ').$a->title, Str::limit($a->body, 120), route('announcements'), $a->is_urgent ? 'siren' : 'megaphone', mail: $a->is_urgent);
        }

        $this->showForm = false;
        $this->toast('Pengumuman diterbitkan.');
    }

    public function open(int $id): void
    {
        $this->openId = $this->openId === $id ? null : $id;
        if ($this->openId) {
            AnnouncementRead::firstOrCreate(['announcement_id' => $id, 'user_id' => auth()->id()], ['read_at' => now()]);
        }
    }

    public function delete(int $id): void
    {
        $a = Announcement::findOrFail($id);
        abort_unless($a->created_by === auth()->id() || auth()->user()->can('pengumuman.hapus'), 403);
        $a->delete();
        $this->toast('Pengumuman dihapus.');
    }

    /** Hanya pengumuman yang boleh dilihat pengguna ini. */
    protected function baseQuery(): Builder
    {
        return Announcement::with(['creator', 'classGroup', 'reads'])->withCount('reads')->visibleTo(auth()->user());
    }

    protected function filters(): array
    {
        $user = auth()->user();

        return [
            Filter::search('cari', ['title', 'body'], 'Cari judul / isi...'),
            Filter::select('sasaran', 'Sasaran', Announcement::AUDIENCES, 'audience'),
            Filter::relation('kelompok', 'Kelompok', 'class_group_id', fn () => ClassGroup::where('is_active', true)->orderBy('age_min')->pluck('name', 'id')),
            Filter::dateRange('tanggal', 'Tanggal terbit', 'published_at'),
            Filter::boolean('penting', 'Penting / darurat', fn (Builder $q) => $q->where('is_urgent', true)),
            Filter::boolean('belum_dibaca', 'Belum saya baca', fn (Builder $q) => $q->whereDoesntHave('reads', fn ($r) => $r->where('user_id', $user->id))),
        ];
    }

    protected function sortable(): array
    {
        return ['published_at' => 'Tanggal terbit', 'title' => 'Judul'];
    }

    protected function defaultSort(): array
    {
        return ['published_at', 'desc'];
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.communication.announcements', [
            'announcements' => $this->rows(),
            'groups' => $user->isLimitedToTaughtGroups() ? $user->teachingGroups()->pluck('name', 'id') : ClassGroup::where('is_active', true)->pluck('name', 'id'),
            'canManage' => $user->can('pengumuman.kelola'),
            'audiences' => $user->isLimitedToTaughtGroups() ? ['kelompok' => Announcement::AUDIENCES['kelompok']] : Announcement::AUDIENCES,
        ]);
    }
}
