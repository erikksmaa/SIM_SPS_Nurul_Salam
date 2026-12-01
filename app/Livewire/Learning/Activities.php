<?php

namespace App\Livewire\Learning;

use App\Livewire\Concerns\ScopesTeacherGroups;
use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\DailyActivity;
use App\Models\User;
use App\Services\MediaService;
use App\Support\Notifier;
use App\Support\Table\Filter;
use App\Support\UploadPreview;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Kegiatan harian & jurnal pembelajaran guru; dipublikasikan ke portal wali */
#[Layout('components.layouts.app')]
#[Title('Kegiatan & Jurnal')]
class Activities extends Component
{
    use ScopesTeacherGroups, Toasts, WithDataTable, WithFileUploads;

    public bool $showForm = false;

    public ?int $editingId = null;

    public array $form = [];

    public $photo;

    public function create(): void
    {
        abort_unless($this->canWrite(), 403);
        $this->resetValidation();
        $this->editingId = null;
        $this->photo = null;
        $this->form = ['class_group_id' => (int) $this->filterValue('kelompok') ?: $this->accessibleGroups()->first()?->id, 'date' => today()->toDateString(), 'title' => '', 'category' => 'bermain', 'description' => '',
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
            'photo' => ['nullable', 'image', 'mimes:'.UploadPreview::BROWSER_IMAGE_MIMES, 'max:4096', MediaService::rule()],
        ], [], ['form.title' => 'judul kegiatan', 'form.description' => 'deskripsi'])['form'];

        $this->ensureGroupAccess((int) $data['class_group_id']);

        $previousPhoto = $this->editingId ? DailyActivity::whereKey($this->editingId)->value('photo') : null;
        if ($this->photo) {
            $data['photo'] = app(MediaService::class)->store($this->photo, 'activities', 'public', 'photo', 'photo');
        }

        $activity = DailyActivity::updateOrCreate(['id' => $this->editingId], $data + ['teacher_id' => auth()->id()]);
        if ($this->photo && $previousPhoto) {
            app(MediaService::class)->delete($previousPhoto);
        }

        if (! $this->editingId && $activity->is_published) {
            $parents = User::whereHas('guardian.students', fn ($q) => $q->where('class_group_id', $activity->class_group_id)->where('status', 'aktif'))->get();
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
        app(MediaService::class)->delete($a->photo);
        $this->toast('Kegiatan dihapus.');
    }

    protected function writePermission(): string
    {
        return 'kegiatan.kelola';
    }

    /** Hanya kelompok yang boleh diakses (guru: kelompok yang diampu). */
    protected function baseQuery(): Builder
    {
        return DailyActivity::with(['teacher', 'classGroup'])->whereIn('class_group_id', $this->accessibleGroups()->pluck('id'));
    }

    protected function filters(): array
    {
        $groups = $this->accessibleGroups();

        return [
            Filter::search('cari', ['title', 'description'], 'Cari judul / deskripsi...'),
            Filter::relation('kelompok', 'Kelompok', 'class_group_id', $groups->pluck('name', 'id'))->default((string) $groups->first()?->id),
            Filter::select('kategori', 'Kategori', collect(DailyActivity::CATEGORIES)->map(fn ($c) => $c[0]), 'category'),
            Filter::select('terbit', 'Status', ['1' => 'Terbit ke wali', '0' => 'Draf'], 'is_published'),
            Filter::dateRange('tanggal', 'Tanggal kegiatan', 'date'),
            Filter::boolean('foto', 'Ada foto', fn (Builder $q) => $q->whereNotNull('photo')),
        ];
    }

    protected function sortable(): array
    {
        return ['date' => 'Tanggal kegiatan', 'title' => 'Judul'];
    }

    /** Kegiatan terbaru (tanggal kegiatan) di atas. */
    protected function defaultSort(): array
    {
        return ['date', 'desc'];
    }

    public function render()
    {
        return view('livewire.learning.activities', [
            'groups' => $this->accessibleGroups(),
            'activities' => $this->rows(),
            'canWrite' => $this->canWrite(),
        ]);
    }
}
