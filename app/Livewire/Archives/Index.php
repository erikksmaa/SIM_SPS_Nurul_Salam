<?php

namespace App\Livewire\Archives;

use App\Livewire\Concerns\Toasts;
use App\Models\Archive;
use App\Models\Letter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/** Arsip digital terpusat dengan pencarian, kategori, dan tingkat akses */
#[Layout('components.layouts.app')]
#[Title('Arsip Digital')]
class Index extends Component
{
    use Toasts, WithFileUploads, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'kategori')]
    public string $category = '';

    #[Url(as: 'tahun')]
    public string $year = '';

    public bool $showForm = false;

    public array $form = [];

    public $file;

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'category', 'year'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        Gate::authorize('kelola-arsip');
        $this->resetValidation();
        $this->file = null;
        $this->form = ['title' => '', 'category' => $this->category ?: 'lainnya', 'description' => '', 'document_date' => today()->toDateString(), 'access' => 'semua_pegawai', 'tags' => ''];
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('kelola-arsip');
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
        Gate::authorize('kelola-arsip');
        $archive = Archive::findOrFail($id);
        // Arsip otomatis (mis. surat terbit) hanya dihapus lewat modul sumbernya
        abort_if($archive->source_type !== null, 422, 'Arsip otomatis tidak dapat dihapus dari sini.');
        abort_unless($archive->uploaded_by === auth()->id() || auth()->user()->hasRole('admin', 'kepsek'), 403);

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

        $archives = (clone $base)->with(['uploader', 'source'])
            ->when($this->category, fn ($q, $c) => $q->where('category', $c))
            ->when($this->year, fn ($q, $y) => $q->whereYear('document_date', $y))
            ->when($this->search, fn ($q, $s) => $q->where(fn ($q) => $q
                ->where('title', 'like', "%{$s}%")
                ->orWhere('description', 'like', "%{$s}%")
                ->orWhere('tags', 'like', "%{$s}%")
                ->orWhere('file_name', 'like', "%{$s}%")))
            ->latest('document_date')->latest('id')
            ->paginate(20);

        return view('livewire.archives.index', [
            'archives' => $archives,
            'counts' => (clone $base)->selectRaw('category, count(*) as total')->groupBy('category')->pluck('total', 'category'),
            'years' => (clone $base)->whereNotNull('document_date')->selectRaw('year(document_date) as y')->distinct()->orderByDesc('y')->pluck('y')->mapWithKeys(fn ($y) => [$y => $y]),
            'totalSize' => (clone $base)->sum('size'),
            'canManage' => $user->can('kelola-arsip'),
            'letterClass' => (new Letter)->getMorphClass(),
        ]);
    }
}
