<?php

namespace App\Livewire\Archives;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Archive;
use App\Models\Letter;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Arsip digital terpusat dengan pencarian, kategori, dan tingkat akses */
#[Layout('components.layouts.app')]
#[Title('Arsip Digital')]
class Index extends Component
{
    use Toasts, WithDataTable, WithFileUploads;

    public bool $showForm = false;

    public array $form = [];

    public $file;

    /** Hanya arsip dengan tingkat akses yang dimiliki pengguna. */
    protected function baseQuery(): Builder
    {
        return Archive::visibleTo(auth()->user())->with(['uploader', 'source']);
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['title', 'description', 'tags', 'file_name'], 'Judul, kata kunci, nomor...'),
            Filter::select('kategori', 'Kategori', Archive::CATEGORIES, 'category'),
            Filter::select('akses', 'Akses', collect(Archive::ACCESS)->map(fn ($access) => $access[0]), 'access'),
            Filter::select('tahun', 'Tahun', fn () => Archive::visibleTo(auth()->user())->whereNotNull('document_date')->selectRaw('year(document_date) as y')->distinct()->orderByDesc('y')->pluck('y')->mapWithKeys(fn ($y) => [$y => $y]),
                fn (Builder $q, string $year) => $q->whereYear('document_date', $year)),
            Filter::dateRange('tanggal', 'Tanggal dokumen', 'document_date'),
        ];
    }

    protected function sortable(): array
    {
        return ['document_date' => 'Tanggal dokumen', 'title' => 'Judul', 'created_at' => 'Diunggah', 'size' => 'Ukuran'];
    }

    protected function defaultSort(): array
    {
        return ['document_date', 'desc'];
    }

    public function create(): void
    {
        Gate::authorize('arsip.kelola');
        $this->resetValidation();
        $this->file = null;
        $this->form = ['title' => '', 'category' => $this->category ?: 'lainnya', 'description' => '', 'document_date' => today()->toDateString(), 'access' => 'semua_pegawai', 'tags' => ''];
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('arsip.kelola');
        $data = $this->validate([
            'form.title' => 'required|string|max:255',
            'form.category' => 'required|in:'.implode(',', array_keys(Archive::CATEGORIES)),
            'form.description' => 'nullable|string|max:2000',
            'form.document_date' => 'nullable|date',
            'form.access' => 'required|in:'.implode(',', array_keys(Archive::ACCESS)),
            'form.tags' => 'nullable|string|max:255',
            'file' => 'required|file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,ppt,pptx,csv,zip',
        ], [], ['form.title' => 'judul', 'file' => 'berkas'])['form'];

        Archive::create($data + [
            'file_path' => $this->file->store('archives', 'local'),
            'file_name' => $this->file->getClientOriginalName(),
            'mime' => $this->file->getMimeType(),
            'size' => $this->file->getSize(),
            'uploaded_by' => auth()->id(),
        ]);

        $this->showForm = false;
        $this->toast('Dokumen diarsipkan.');
    }

    public function delete(int $id): void
    {
        Gate::authorize('arsip.kelola');
        $archive = Archive::findOrFail($id);
        // Arsip otomatis (mis. surat terbit) hanya dihapus lewat modul sumbernya
        abort_if($archive->source_type !== null, 422, 'Arsip otomatis tidak dapat dihapus dari sini.');
        abort_unless($archive->uploaded_by === auth()->id() || auth()->user()->can('arsip.hapus'), 403);

        if ($archive->file_path) {
            Storage::disk('local')->delete($archive->file_path);
        }
        $archive->delete();
        $this->toast('Arsip dihapus.');
    }

    public function render()
    {
        $user = auth()->user();
        $base = Archive::visibleTo($user);

        $archives = $this->rows();

        return view('livewire.archives.index', [
            'archives' => $archives,
            'counts' => (clone $base)->selectRaw('category, count(*) as total')->groupBy('category')->pluck('total', 'category'),
            'totalSize' => (clone $base)->sum('size'),
            'canManage' => $user->can('arsip.kelola'),
            'letterClass' => (new Letter)->getMorphClass(),
        ]);
    }
}
