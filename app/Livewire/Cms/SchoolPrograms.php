<?php

namespace App\Livewire\Cms;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\SchoolProgram;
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

/** Katalog kegiatan rutin anak untuk halaman Akademik › Kegiatan anak. */
#[Layout('components.layouts.app')]
#[Title('Katalog Kegiatan Anak')]
class SchoolPrograms extends Component
{
    use Toasts, WithDataTable, WithFileUploads;

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array{title: string, frequency: string, description: string, sort: int|string, is_published: bool} */
    public array $form = [];

    public $photo;

    public function create(): void
    {
        Gate::authorize('program_kegiatan.kelola');
        $this->resetValidation();
        [$this->editingId, $this->photo] = [null, null];
        $this->form = ['title' => '', 'frequency' => 'harian', 'description' => '', 'sort' => (SchoolProgram::max('sort') ?? 0) + 1, 'is_published' => true];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('program_kegiatan.kelola');
        $this->resetValidation();
        $program = SchoolProgram::findOrFail($id);
        [$this->editingId, $this->photo] = [$id, null];
        $this->form = $program->only(['title', 'frequency', 'sort', 'is_published']) + ['description' => (string) $program->description];
        $this->showForm = true;
    }

    public function save(MediaService $media): void
    {
        Gate::authorize('program_kegiatan.kelola');
        $data = $this->validate([
            'form.title' => 'required|string|max:150',
            'form.frequency' => ['required', Rule::in(array_keys(SchoolProgram::FREQUENCIES))],
            'form.description' => 'nullable|string|max:1000',
            'form.sort' => 'required|integer|min:0|max:9999',
            'form.is_published' => 'boolean',
            'photo' => ['nullable', 'image', 'mimes:'.UploadPreview::BROWSER_IMAGE_MIMES, 'max:4096', MediaService::rule()],
        ], [], ['form.title' => 'nama kegiatan', 'form.frequency' => 'frekuensi', 'form.sort' => 'urutan'])['form'];

        $data['description'] = $data['description'] ?: null;
        $previousPhoto = $this->editingId ? SchoolProgram::whereKey($this->editingId)->value('photo') : null;
        if ($this->photo) {
            $data['photo'] = $media->store($this->photo, 'school-programs', 'public', 'photo', 'photo');
        }

        SchoolProgram::updateOrCreate(['id' => $this->editingId], $data);
        if ($this->photo && $previousPhoto) {
            $media->delete($previousPhoto);
        }

        $this->showForm = false;
        $this->toast('Kegiatan disimpan.');
    }

    public function togglePublished(int $id): void
    {
        Gate::authorize('program_kegiatan.kelola');
        $program = SchoolProgram::findOrFail($id);
        $program->update(['is_published' => ! $program->is_published]);
    }

    public function delete(int $id, MediaService $media): void
    {
        Gate::authorize('program_kegiatan.hapus');
        $program = SchoolProgram::findOrFail($id);
        $program->delete();
        $media->delete($program->photo);
        $this->toast('Kegiatan dihapus.');
    }

    protected function baseQuery(): Builder
    {
        return SchoolProgram::query();
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['title', 'description'], 'Cari nama kegiatan...'),
            Filter::select('frekuensi', 'Frekuensi', collect(SchoolProgram::FREQUENCIES)->map(fn ($f) => $f[0]), 'frequency'),
            Filter::select('tampil', 'Tampil di website', ['1' => 'Ditampilkan', '0' => 'Disembunyikan'], 'is_published'),
        ];
    }

    protected function sortable(): array
    {
        return ['sort' => 'Urutan', 'title' => 'Nama', 'created_at' => 'Terbaru'];
    }

    protected function defaultSort(): array
    {
        return ['sort', 'asc'];
    }

    public function render()
    {
        return view('livewire.cms.school-programs', [
            'programs' => $this->rows(),
            'canManage' => auth()->user()->can('program_kegiatan.kelola'),
            'canDelete' => auth()->user()->can('program_kegiatan.hapus'),
        ]);
    }
}
