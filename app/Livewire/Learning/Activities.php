<?php

namespace App\Livewire\Learning;

use App\Livewire\Concerns\ScopesTeacherGroups;
use App\Livewire\Concerns\Toasts;
use App\Models\DailyActivity;
use App\Support\Notifier;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/** Kegiatan harian & jurnal pembelajaran guru; dipublikasikan ke portal wali */
#[Layout('components.layouts.app')]
#[Title('Kegiatan & Jurnal')]
class Activities extends Component
{
    use ScopesTeacherGroups, Toasts, WithFileUploads, WithPagination;

    #[Url(as: 'kelompok')]
    public ?int $groupId = null;

    public bool $showForm = false;

    public ?int $editingId = null;

    public array $form = [];

    public $photo;

    public function mount(): void
    {
        $this->groupId ??= $this->accessibleGroups()->first()?->id;
    }

    public function updatedGroupId(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        abort_unless($this->canWrite(), 403);
        $this->resetValidation();
        $this->editingId = null;
        $this->photo = null;
        $this->form = ['class_group_id' => $this->groupId, 'date' => today()->toDateString(), 'title' => '', 'category' => 'bermain', 'description' => '',
            'reflection' => '', 'obstacles' => '', 'follow_up' => '', 'home_activity' => '', 'is_published' => true];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        abort_unless($this->canWrite(), 403);
        $a = DailyActivity::findOrFail($id);
        $this->ensureGroupAccess($a->class_group_id);
        $this->resetValidation();
        $this->editingId = $id;
        $this->photo = null;
        $this->form = [...$a->only(['class_group_id', 'title', 'category', 'description', 'reflection', 'obstacles', 'follow_up', 'home_activity', 'is_published']), 'date' => $a->date->toDateString()];
        $this->showForm = true;
    }

    public function save(): void
    {
        abort_unless($this->canWrite(), 403);
        $data = $this->validate([
            'form.class_group_id' => 'required|integer',
            'form.date' => 'required|date|before_or_equal:today',
            'form.title' => 'required|string|max:150',
            'form.category' => 'required|in:'.implode(',', array_keys(DailyActivity::CATEGORIES)),
            'form.description' => 'required|string|max:3000',
            'form.reflection' => 'nullable|string|max:2000',
            'form.obstacles' => 'nullable|string|max:2000',
            'form.follow_up' => 'nullable|string|max:2000',
            'form.home_activity' => 'nullable|string|max:1000',
            'form.is_published' => 'boolean',
            'photo' => 'nullable|image|max:4096',
        ], [], ['form.title' => 'judul kegiatan', 'form.description' => 'deskripsi'])['form'];

        $this->ensureGroupAccess((int) $data['class_group_id']);

        if ($this->photo) {
            $data['photo'] = $this->photo->store('activities', 'public');
        }

        $activity = DailyActivity::updateOrCreate(['id' => $this->editingId], $data + ['teacher_id' => auth()->id()]);

        if (! $this->editingId && $activity->is_published) {
            $parents = \App\Models\User::whereHas('guardian.students', fn ($q) => $q->where('class_group_id', $activity->class_group_id)->where('status', 'aktif'))->get();
            Notifier::users($parents, 'Kegiatan baru di '.$activity->classGroup->name, $activity->title, route('parent.activities'), 'palette');
        }

        $this->showForm = false;
        $this->toast('Kegiatan disimpan'.($activity->is_published ? ' dan terlihat oleh wali.' : '.'));
    }

    public function delete(int $id): void
    {
        abort_unless($this->canWrite(), 403);
        $a = DailyActivity::findOrFail($id);
        $this->ensureGroupAccess($a->class_group_id);
        $a->delete();
        $this->toast('Kegiatan dihapus.');
    }

    public function render()
    {
        return view('livewire.learning.activities', [
            'groups' => $this->accessibleGroups(),
            'activities' => DailyActivity::with(['teacher', 'classGroup'])
                ->where('class_group_id', $this->groupId)
                ->latest('date')->latest()->paginate(12),
            'canWrite' => $this->canWrite(),
        ]);
    }
}
