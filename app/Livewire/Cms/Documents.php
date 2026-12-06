<?php

namespace App\Livewire\Cms;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\PublicDocument;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Dokumen sekolah yang bisa diunduh umum dari website (Akademik › Dokumen sekolah).
 * Berkas di disk privat dan diunduh lewat rute yang menghitung jumlah unduhan; arsip internal tidak tersentuh.
 */
#[Layout('components.layouts.app')]
#[Title('Dokumen Sekolah')]
class Documents extends Component
{
    use Toasts, WithDataTable, WithFileUploads;

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array{title: string, category: string, description: string, sort: int|string, is_published: bool} */
    public array $form = [];

    public $file;

    public function create(): void
    {
        Gate::authorize('dokumen_publik.kelola');
        $this->resetValidation();
        [$this->editingId, $this->file] = [null, null];
        $this->form = ['title' => '', 'category' => PublicDocument::CATEGORIES[0], 'description' => '', 'sort' => 0, 'is_published' => true];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('dokumen_publik.kelola');
        $this->resetValidation();
        $document = PublicDocument::findOrFail($id);
        [$this->editingId, $this->file] = [$id, null];
        $this->form = $document->only(['title', 'category', 'sort', 'is_published']) + ['description' => (string) $document->description];
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('dokumen_publik.kelola');
        $data = $this->validate([
            'form.title' => 'required|string|max:200',
            'form.category' => ['required', Rule::in(PublicDocument::CATEGORIES)],
            'form.description' => 'nullable|string|max:500',
            'form.sort' => 'required|integer|min:0|max:9999',
            'form.is_published' => 'boolean',
            'file' => [$this->editingId ? 'nullable' : 'required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png', 'max:10240'],
        ], [], ['form.title' => 'judul', 'form.category' => 'kategori', 'file' => 'berkas'])['form'];

        $data['description'] = $data['description'] ?: null;
        $previousPath = $this->editingId ? PublicDocument::whereKey($this->editingId)->value('file_path') : null;
        if ($this->file) {
            $data += [
                'file_path' => $this->file->store('public-documents', 'local'),
                'file_name' => $this->file->getClientOriginalName(),
                'mime' => $this->file->getMimeType(),
                'size' => $this->file->getSize(),
            ];
        }

        PublicDocument::updateOrCreate(['id' => $this->editingId], $data);
        if ($this->file && $previousPath) {
            Storage::disk('local')->delete($previousPath);
        }

        $this->showForm = false;
        $this->toast('Dokumen disimpan.');
    }

    public function togglePublished(int $id): void
    {
        Gate::authorize('dokumen_publik.kelola');
        $document = PublicDocument::findOrFail($id);
        $document->update(['is_published' => ! $document->is_published]);
    }

    public function delete(int $id): void
    {
        Gate::authorize('dokumen_publik.hapus');
        $document = PublicDocument::findOrFail($id);
        $document->delete();
        Storage::disk('local')->delete($document->file_path);
        $this->toast('Dokumen dihapus.');
    }

    protected function baseQuery(): Builder
    {
        return PublicDocument::query();
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['title', 'file_name'], 'Cari judul / nama berkas...'),
            Filter::select('kategori', 'Kategori', array_combine(PublicDocument::CATEGORIES, PublicDocument::CATEGORIES), 'category'),
            Filter::select('tampil', 'Tampil di website', ['1' => 'Ditampilkan', '0' => 'Disembunyikan'], 'is_published'),
        ];
    }

    protected function sortable(): array
    {
        return ['updated_at' => 'Terakhir diperbarui', 'title' => 'Judul', 'download_count' => 'Jumlah unduhan'];
    }

    protected function defaultSort(): array
    {
        return ['updated_at', 'desc'];
    }

    public function render()
    {
        return view('livewire.cms.documents', [
            'documents' => $this->rows(),
            'canManage' => auth()->user()->can('dokumen_publik.kelola'),
            'canDelete' => auth()->user()->can('dokumen_publik.hapus'),
        ]);
    }
}
