<?php

namespace App\Livewire\Cms;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Post;
use App\Models\User;
use App\Services\MediaService;
use App\Support\Table\Filter;
use App\Support\UploadPreview;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Berita & artikel website. Isi ditulis dengan format Markdown sederhana. */
#[Layout('components.layouts.app')]
#[Title('Berita & Artikel')]
class Posts extends Component
{
    use Toasts, WithDataTable, WithFileUploads;

    public bool $showForm = false;

    public ?int $editingId = null;

    public array $form = [];

    public $cover;

    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->cover = null;
        $this->form = ['type' => 'berita', 'title' => '', 'excerpt' => '', 'body' => '', 'is_published' => true, 'published_at' => now()->format('Y-m-d\TH:i')];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->resetValidation();
        $p = Post::findOrFail($id);
        $this->editingId = $id;
        $this->cover = null;
        $this->form = [...$p->only(['type', 'title', 'excerpt', 'body', 'is_published']), 'published_at' => $p->published_at?->format('Y-m-d\TH:i')];
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.type' => 'required|in:berita,artikel',
            'form.title' => 'required|string|max:200',
            'form.excerpt' => 'nullable|string|max:300',
            'form.body' => 'required|string',
            'form.is_published' => 'boolean',
            'form.published_at' => 'nullable|date',
            'cover' => ['nullable', 'image', 'mimes:'.UploadPreview::BROWSER_IMAGE_MIMES, 'max:4096', MediaService::rule()],
        ], [], ['form.title' => 'judul', 'form.body' => 'isi'])['form'];

        $data['excerpt'] = $data['excerpt'] ?: null;
        $data['published_at'] = $data['published_at'] ?: now();
        $previousCover = $this->editingId ? Post::whereKey($this->editingId)->value('cover') : null;
        if ($this->cover) {
            $data['cover'] = app(MediaService::class)->store($this->cover, 'posts', 'public', 'photo', 'cover');
        }

        $post = Post::updateOrCreate(['id' => $this->editingId], $data + ['author_id' => auth()->id()]);
        if ($this->cover && $previousCover) {
            app(MediaService::class)->delete($previousCover);
        }
        $this->showForm = false;
        $this->toast('Berita disimpan.'.($post->is_published ? ' Sudah tampil di website.' : ''));
    }

    public function delete(int $id): void
    {
        $post = Post::findOrFail($id);
        $post->delete();
        app(MediaService::class)->delete($post->cover);
        $this->toast('Berita dihapus.');
    }

    public function render()
    {
        return view('livewire.cms.posts', [
            'posts' => $this->rows(),
        ]);
    }

    protected function baseQuery(): Builder
    {
        return Post::with('author');
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['title', 'excerpt'], 'Cari judul...'),
            Filter::select('jenis', 'Jenis', ['berita' => 'Berita', 'artikel' => 'Artikel'], 'type'),
            Filter::select('status', 'Status', ['tayang' => 'Tayang', 'terjadwal' => 'Terjadwal', 'draf' => 'Draf'], fn (Builder $q, string $status) => match ($status) {
                'tayang' => $q->where('is_published', true)->where('published_at', '<=', now()),
                'terjadwal' => $q->where('is_published', true)->where('published_at', '>', now()),
                default => $q->where('is_published', false),
            }),
            Filter::relation('penulis', 'Penulis', 'author_id', fn () => User::whereIn('id', Post::select('author_id'))->orderBy('name')->pluck('name', 'id')),
            Filter::dateRange('tanggal', 'Tanggal terbit', 'published_at'),
        ];
    }

    protected function sortable(): array
    {
        return ['published_at' => 'Tanggal terbit', 'title' => 'Judul'];
    }

    protected function defaultSort(): array
    {
        return ['published_at', 'desc'];
    }
}
