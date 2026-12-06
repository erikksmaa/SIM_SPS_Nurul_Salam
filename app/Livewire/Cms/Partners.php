<?php

namespace App\Livewire\Cms;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Partner;
use App\Services\MediaService;
use App\Support\Table\Filter;
use App\Support\UploadPreview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Mitra & CSR untuk halaman Profil › Mitra & CSR dan strip mitra di beranda. */
#[Layout('components.layouts.app')]
#[Title('Mitra & CSR')]
class Partners extends Component
{
    use Toasts, WithDataTable, WithFileUploads;

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array{name: string, kind: string, description: string, period: string, url: string, sort: int|string, is_published: bool} */
    public array $form = [];

    public $logo;

    public function create(): void
    {
        Gate::authorize('mitra.kelola');
        $this->resetValidation();
        [$this->editingId, $this->logo] = [null, null];
        $this->form = ['name' => '', 'kind' => '', 'description' => '', 'period' => '', 'url' => '', 'sort' => (Partner::max('sort') ?? 0) + 1, 'is_published' => true];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('mitra.kelola');
        $this->resetValidation();
        $partner = Partner::findOrFail($id);
        [$this->editingId, $this->logo] = [$id, null];
        $this->form = ['name' => $partner->name, 'sort' => $partner->sort, 'is_published' => $partner->is_published]
            + collect($partner->only(['kind', 'description', 'period', 'url']))->map(fn ($value) => (string) $value)->all();
        $this->showForm = true;
    }

    public function save(MediaService $media): void
    {
        Gate::authorize('mitra.kelola');
        $data = $this->validate([
            'form.name' => 'required|string|max:150',
            'form.kind' => 'nullable|string|max:100',
            'form.description' => 'nullable|string|max:1000',
            'form.period' => 'nullable|string|max:60',
            'form.url' => 'nullable|url:http,https|max:255',
            'form.sort' => 'required|integer|min:0|max:9999',
            'form.is_published' => 'boolean',
            'logo' => ['nullable', 'image', 'mimes:'.UploadPreview::BROWSER_IMAGE_MIMES, 'max:2048', MediaService::rule()],
        ], [], ['form.name' => 'nama mitra', 'form.kind' => 'jenis kerja sama', 'form.url' => 'tautan situs', 'form.sort' => 'urutan'])['form'];

        foreach (['kind', 'description', 'period', 'url'] as $field) {
            $data[$field] = $data[$field] ?: null;
        }
        $previousLogo = $this->editingId ? Partner::whereKey($this->editingId)->value('logo') : null;
        if ($this->logo) {
            $data['logo'] = $media->store($this->logo, 'partners', 'public', 'logo', 'logo');
        }

        Partner::updateOrCreate(['id' => $this->editingId], $data);
        if ($this->logo && $previousLogo) {
            $media->delete($previousLogo);
        }

        $this->showForm = false;
        $this->toast('Mitra disimpan.');
    }

    public function togglePublished(int $id): void
    {
        Gate::authorize('mitra.kelola');
        $partner = Partner::findOrFail($id);
        $partner->update(['is_published' => ! $partner->is_published]);
    }

    public function delete(int $id, MediaService $media): void
    {
        Gate::authorize('mitra.hapus');
        $partner = Partner::findOrFail($id);
        $partner->delete();
        $media->delete($partner->logo);
        $this->toast('Mitra dihapus.');
    }

    protected function baseQuery(): Builder
    {
        return Partner::query();
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['name', 'kind', 'description'], 'Cari nama / jenis kerja sama...'),
            Filter::select('tampil', 'Tampil di website', ['1' => 'Ditampilkan', '0' => 'Disembunyikan'], 'is_published'),
        ];
    }

    protected function sortable(): array
    {
        return ['sort' => 'Urutan', 'name' => 'Nama', 'created_at' => 'Terbaru'];
    }

    protected function defaultSort(): array
    {
        return ['sort', 'asc'];
    }

    public function render()
    {
        return view('livewire.cms.partners', [
            'partners' => $this->rows(),
            'canManage' => auth()->user()->can('mitra.kelola'),
            'canDelete' => auth()->user()->can('mitra.hapus'),
        ]);
    }
}
