<?php

namespace App\Livewire\Communication;

use App\Livewire\Concerns\Toasts;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\ClassGroup;
use App\Models\User;
use App\Support\Notifier;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/** Pengumuman sekolah, kelompok, dan darurat dengan konfirmasi baca */
#[Layout('components.layouts.app')]
#[Title('Pengumuman')]
class Announcements extends Component
{
    use Toasts, WithPagination;

    public bool $showForm = false;

    public array $form = [];

    public ?int $openId = null;

    public function create(): void
    {
        Gate::authorize('kelola-pengumuman');
        $this->resetValidation();
        $user = auth()->user();
        $this->form = ['title' => '', 'body' => '', 'audience' => $user->hasRole('guru') ? 'kelompok' : 'semua', 'class_group_id' => $user->teachingGroups()->value('id'),
            'is_urgent' => false, 'is_public' => false, 'published_at' => now()->format('Y-m-d\TH:i')];
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('kelola-pengumuman');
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
        if ($user->hasRole('guru')) {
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
            Notifier::users($recipients, ($a->is_urgent ? '⚠️ ' : '').'Pengumuman: '.$a->title, \Illuminate\Support\Str::limit($a->body, 120), route('announcements'), 'megaphone', mail: $a->is_urgent);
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
        abort_unless($a->created_by === auth()->id() || auth()->user()->hasRole('admin', 'kepsek'), 403);
        $a->delete();
        $this->toast('Pengumuman dihapus.');
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.communication.announcements', [
            'announcements' => Announcement::with(['creator', 'classGroup', 'reads'])->withCount('reads')
                ->visibleTo($user)->latest('published_at')->paginate(10),
            'groups' => $user->hasRole('guru') ? $user->teachingGroups()->pluck('name', 'id') : ClassGroup::where('is_active', true)->pluck('name', 'id'),
            'canManage' => $user->can('kelola-pengumuman'),
            'audiences' => $user->hasRole('guru') ? ['kelompok' => Announcement::AUDIENCES['kelompok']] : Announcement::AUDIENCES,
        ]);
    }
}
