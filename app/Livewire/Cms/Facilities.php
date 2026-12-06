<?php

namespace App\Livewire\Cms;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Facility;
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

/** Sarana & fasilitas untuk halaman Profil › Sarana & fasilitas. */
#[Layout('components.layouts.app')]
#[Title('Sarana & Fasilitas')]
class Facilities extends Component
{
    use Toasts, WithDataTable, WithFileUploads;

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array{name: string, group: string, description: string, units: int|string, condition: string, sort: int|string, is_published: bool} */
    public array $form = [];

    public $photo;

    public function create(): void
    {
        Gate::authorize('fasilitas.kelola');
        $this->resetValidation();
        [$this->editingId, $this->photo] = [null, null];
        $this->form = ['name' => '', 'group' => 'fasilitas', 'description' => '', 'units' => 1, 'condition' => 'baik', 'sort' => (Facility::max('sort') ?? 0) + 1, 'is_published' => true];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('fasilitas.kelola');
        $this->resetValidation();
        $facility = Facility::findOrFail($id);
        [$this->editingId, $this->photo] = [$id, null];
        $this->form = $facility->only(['name', 'group', 'units', 'condition', 'sort', 'is_published']) + ['description' => (string) $facility->description];
        $this->showForm = true;
    }

    public function save(MediaService $media): void
    {
        Gate::authorize('fasilitas.kelola');
        $data = $this->validate([
            'form.name' => 'required|string|max:150',
            'form.group' => ['required', Rule::in(array_keys(Facility::GROUPS))],
            'form.description' => 'nullable|string|max:1000',
            'form.units' => 'required|integer|min:0|max:999',
            'form.condition' => ['required', Rule::in(array_keys(Facility::CONDITIONS))],
            'form.sort' => 'required|integer|min:0|max:9999',
            'form.is_published' => 'boolean',
            'photo' => ['nullable', 'image', 'mimes:'.UploadPreview::BROWSER_IMAGE_MIMES, 'max:4096', MediaService::rule()],
        ], [], ['form.name' => 'nama', 'form.units' => 'jumlah unit', 'form.sort' => 'urutan'])['form'];

        $data['description'] = $data['description'] ?: null;
        $previousPhoto = $this->editingId ? Facility::whereKey($this->editingId)->value('photo') : null;
        if ($this->photo) {
            $data['photo'] = $media->store($this->photo, 'facilities', 'public', 'photo', 'photo');
        }

        Facility::updateOrCreate(['id' => $this->editingId], $data);
        if ($this->photo && $previousPhoto) {
            $media->delete($previousPhoto);
        }

        $this->showForm = false;
        $this->toast('Fasilitas disimpan.');
    }

    public function togglePublished(int $id): void
    {
        Gate::authorize('fasilitas.kelola');
        $facility = Facility::findOrFail($id);
        $facility->update(['is_published' => ! $facility->is_published]);
    }

    public function delete(int $id, MediaService $media): void
    {
        Gate::authorize('fasilitas.hapus');
        $facility = Facility::findOrFail($id);
        $facility->delete();
        $media->delete($facility->photo);
        $this->toast('Fasilitas dihapus.');
    }

    protected function baseQuery(): Builder
    {
        return Facility::query();
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['name', 'description'], 'Cari nama fasilitas...'),
            Filter::select('kelompok', 'Kelompok', collect(Facility::GROUPS)->map(fn ($group) => $group[0]), 'group'),
            Filter::select('kondisi', 'Kondisi', Facility::CONDITIONS, 'condition'),
            Filter::select('tampil', 'Tampil di website', ['1' => 'Ditampilkan', '0' => 'Disembunyikan'], 'is_published'),
        ];
    }

    protected function sortable(): array
    {
        return ['sort' => 'Urutan', 'name' => 'Nama', 'units' => 'Jumlah unit', 'created_at' => 'Terbaru'];
    }

    /** Urutan tampil di website. */
    protected function defaultSort(): array
    {
        return ['sort', 'asc'];
    }

    public function render()
    {
        return view('livewire.cms.facilities', [
            'facilities' => $this->rows(),
            'canManage' => auth()->user()->can('fasilitas.kelola'),
            'canDelete' => auth()->user()->can('fasilitas.hapus'),
        ]);
    }
}
