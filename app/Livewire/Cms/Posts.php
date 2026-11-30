<?php

namespace App\Livewire\Cms;

use App\Livewire\Concerns\Toasts;
use App\Models\Post;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/** Berita & artikel website. Isi ditulis dengan format Markdown sederhana. */
#[Layout('components.layouts.app')]
#[Title('Berita & Artikel')]
class Posts extends Component
{
    use Toasts, WithFileUploads, WithPagination;

    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];
    public $cover;
    public string $search = '';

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
            'cover' => 'nullable|image|max:4096',
        ], [], ['form.title' => 'judul', 'form.body' => 'isi'])['form'];

        $data['excerpt'] = $data['excerpt'] ?: null;
        $data['published_at'] = $data['published_at'] ?: now();
        if ($this->cover) {
            $data['cover'] = $this->cover->store('posts', 'public');
        }

        $post = Post::updateOrCreate(['id' => $this->editingId], $data + ['author_id' => auth()->id()]);
        $this->showForm = false;
        $this->toast('Berita disimpan.'.($post->is_published ? ' Sudah tampil di website.' : ''));
    }

    public function delete(int $id): void
    {
        Post::findOrFail($id)->delete();
        $this->toast('Berita dihapus.');
    }

    public function render()
    {
        return view('livewire.cms.posts', [
            'posts' => Post::with('author')->when($this->search, fn ($q) => $q->where('title', 'like', "%{$this->search}%"))->latest('published_at')->paginate(15),
        ]);
    }
}
