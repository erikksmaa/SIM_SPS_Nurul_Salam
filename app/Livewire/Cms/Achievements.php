<?php

namespace App\Livewire\Cms;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Achievement;
use App\Services\MediaService;
use App\Support\Table\Filter;
use App\Support\UploadPreview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Prestasi anak, guru, dan sekolah untuk halaman Profil › Prestasi dan beranda. */
#[Layout('components.layouts.app')]
#[Title('Prestasi')]
class Achievements extends Component
{
    use Toasts, WithDataTable, WithFileUploads;

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array{title: string, year: int|string, level: string, achiever: string, description: string, is_published: bool} */
    public array $form = [];

    public $photo;

    public function create(): void
    {
        Gate::authorize('prestasi.kelola');
        $this->resetValidation();
        [$this->editingId, $this->photo] = [null, null];
        $this->form = ['title' => '', 'year' => (int) date('Y'), 'level' => 'kecamatan', 'achiever' => '', 'description' => '', 'is_published' => true];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('prestasi.kelola');
        $this->resetValidation();
        $achievement = Achievement::findOrFail($id);
        [$this->editingId, $this->photo] = [$id, null];
        $this->form = $achievement->only(['title', 'year', 'level', 'is_published']) + ['achiever' => (string) $achievement->achiever, 'description' => (string) $achievement->description];
        $this->showForm = true;
    }

    public function save(MediaService $media): void
    {
        Gate::authorize('prestasi.kelola');
        $data = $this->validate([
            'form.title' => 'required|string|max:200',
            'form.year' => 'required|integer|min:2000|max:'.(date('Y') + 1),
            'form.level' => ['required', Rule::in(array_keys(Achievement::LEVELS))],
            'form.achiever' => 'nullable|string|max:150',
            'form.description' => 'nullable|string|max:1000',
            'form.is_published' => 'boolean',
            'photo' => ['nullable', 'image', 'mimes:'.UploadPreview::BROWSER_IMAGE_MIMES, 'max:4096', MediaService::rule()],
        ], [], ['form.title' => 'judul prestasi', 'form.year' => 'tahun', 'form.achiever' => 'peraih'])['form'];

        $data['achiever'] = $data['achiever'] ?: null;
        $data['description'] = $data['description'] ?: null;
        $previousPhoto = $this->editingId ? Achievement::whereKey($this->editingId)->value('photo') : null;
        if ($this->photo) {
            $data['photo'] = $media->store($this->photo, 'achievements', 'public', 'photo', 'photo');
        }

        Achievement::updateOrCreate(['id' => $this->editingId], $data);
        if ($this->photo && $previousPhoto) {
            $media->delete($previousPhoto);
        }

        $this->showForm = false;
        $this->toast('Prestasi disimpan.');
    }

    public function togglePublished(int $id): void
    {
        Gate::authorize('prestasi.kelola');
        $achievement = Achievement::findOrFail($id);
        $achievement->update(['is_published' => ! $achievement->is_published]);
    }

    public function delete(int $id, MediaService $media): void
    {
        Gate::authorize('prestasi.hapus');
        $achievement = Achievement::findOrFail($id);
        $achievement->delete();
        $media->delete($achievement->photo);
        $this->toast('Prestasi dihapus.');
    }

    protected function baseQuery(): Builder
    {
        return Achievement::query();
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['title', 'achiever', 'description'], 'Cari judul / peraih...'),
            Filter::select('tingkat', 'Tingkat', Achievement::LEVELS, 'level'),
            Filter::select('tahun', 'Tahun', fn () => Achievement::distinct()->orderByDesc('year')->pluck('year', 'year'), 'year'),
            Filter::select('tampil', 'Tampil di website', ['1' => 'Ditampilkan', '0' => 'Disembunyikan'], 'is_published'),
        ];
    }

    protected function sortable(): array
    {
        return ['year' => 'Tahun', 'title' => 'Judul', 'created_at' => 'Terbaru dicatat'];
    }

    protected function defaultSort(): array
    {
        return ['year', 'desc'];
    }

    protected function initialDirection(string $column): string
    {
        return $column === 'title' ? 'asc' : 'desc';
    }

    public function render()
    {
        return view('livewire.cms.achievements', [
            'achievements' => $this->rows(),
            'canManage' => auth()->user()->can('prestasi.kelola'),
            'canDelete' => auth()->user()->can('prestasi.hapus'),
        ]);
    }
}
