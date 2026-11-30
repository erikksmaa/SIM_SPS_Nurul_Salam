<?php

namespace App\Livewire\Cms;

use App\Livewire\Concerns\Toasts;
use App\Models\GalleryPhoto;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Galeri')]
class Gallery extends Component
{
    use Toasts, WithFileUploads;

    public array $photos = [];
    public string $album = 'Kegiatan';
    public string $videoUrl = '';
    public string $videoTitle = '';

    public function upload(): void
    {
        $this->validate(['photos' => 'required|array|max:20', 'photos.*' => 'image|max:4096', 'album' => 'required|string|max:80'], [], ['photos' => 'foto']);

        foreach ($this->photos as $photo) {
            GalleryPhoto::create([
                'album' => $this->album,
                'title' => pathinfo($photo->getClientOriginalName(), PATHINFO_FILENAME),
                'path' => $photo->store('gallery', 'public'),
                'taken_at' => today(),
            ]);
        }

        $count = count($this->photos);
        $this->photos = [];
        $this->toast("{$count} foto diunggah ke album {$this->album}.");
    }

    public function addVideo(): void
    {
        $this->validate(['videoUrl' => ['required', 'url', 'regex:/(youtube\.com|youtu\.be)/'], 'videoTitle' => 'required|string|max:120'], ['videoUrl.regex' => 'Hanya tautan YouTube yang didukung.'], ['videoUrl' => 'tautan video', 'videoTitle' => 'judul video']);
        GalleryPhoto::create(['album' => $this->album, 'title' => $this->videoTitle, 'video_url' => $this->videoUrl, 'taken_at' => today()]);
        $this->reset(['videoUrl', 'videoTitle']);
        $this->toast('Video ditambahkan.');
    }

    public function toggle(int $id): void
    {
        $p = GalleryPhoto::findOrFail($id);
        $p->update(['is_published' => ! $p->is_published]);
    }

    public function delete(int $id): void
    {
        $p = GalleryPhoto::findOrFail($id);
        if ($p->path) {
            Storage::disk('public')->delete($p->path);
        }
        $p->delete();
        $this->toast('Item galeri dihapus.');
    }

    public function render()
    {
        return view('livewire.cms.gallery', [
            'items' => GalleryPhoto::latest()->get()->groupBy('album'),
            'albums' => GalleryPhoto::distinct()->pluck('album'),
        ]);
    }
}
