<?php

namespace App\Livewire\Cms;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\GalleryPhoto;
use App\Services\MediaService;
use App\Support\Table\Filter;
use App\Support\UploadPreview;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Galeri')]
class Gallery extends Component
{
    use Toasts, WithDataTable, WithFileUploads;

    public array $photos = [];

    public string $album = 'Kegiatan';

    public string $videoUrl = '';

    public string $videoTitle = '';

    /** Bukan "upload": nama itu dipakai $wire.upload milik Livewire di browser. */
    public function uploadPhotos(): void
    {
        $this->validate(['photos' => 'required|array|max:20', 'photos.*' => ['image', 'mimes:'.UploadPreview::BROWSER_IMAGE_MIMES, 'max:4096', MediaService::rule()], 'album' => 'required|string|max:80'], [], ['photos' => 'foto']);

        foreach ($this->photos as $index => $photo) {
            GalleryPhoto::create([
                'album' => $this->album,
                'title' => pathinfo($photo->getClientOriginalName(), PATHINFO_FILENAME),
                'path' => app(MediaService::class)->store($photo, 'gallery', 'public', 'photo', "photos.{$index}"),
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
        app(MediaService::class)->delete($p->path);
        $p->delete();
        $this->toast('Item galeri dihapus.');
    }

    protected function baseQuery(): Builder
    {
        return GalleryPhoto::query();
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['title', 'album'], 'Cari judul / album...'),
            Filter::select('album', 'Album', fn () => GalleryPhoto::distinct()->orderBy('album')->pluck('album', 'album')),
            Filter::select('jenis', 'Jenis', ['foto' => 'Foto', 'video' => 'Video'], fn (Builder $q, string $type) => $type === 'video' ? $q->whereNotNull('video_url') : $q->whereNull('video_url')),
            Filter::select('tampil', 'Tampil di website', ['1' => 'Ditampilkan', '0' => 'Disembunyikan'], 'is_published'),
            Filter::dateRange('tanggal', 'Tanggal', 'taken_at'),
        ];
    }

    protected function sortable(): array
    {
        return ['created_at' => 'Waktu unggah', 'taken_at' => 'Tanggal foto', 'title' => 'Judul'];
    }

    public function render()
    {
        $items = $this->rows();

        return view('livewire.cms.gallery', [
            'page' => $items,
            'items' => $items->getCollection()->groupBy('album'),
            'albums' => GalleryPhoto::distinct()->pluck('album'),
        ]);
    }
}
