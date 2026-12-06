<?php

namespace App\Http\Controllers;

use App\Models\Achievement;
use App\Models\Event;
use App\Models\Facility;
use App\Models\Faq;
use App\Models\LearningMaterial;
use App\Models\Post;
use App\Models\PublicDocument;
use App\Models\SchoolProgram;
use App\Support\SiteMenu;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Pencarian website publik. Hanya konten yang memang terbit untuk umum: berita, agenda publik,
 * katalog kegiatan, materi bertanda publik, dokumen sekolah, fasilitas, prestasi, dan FAQ.
 */
class SearchController extends Controller
{
    private const PER_GROUP = 6;

    public function __invoke(Request $request): View
    {
        $query = Str::of((string) $request->query('q'))->squish()->limit(100, '')->toString();
        $groups = mb_strlen($query) >= 2 ? $this->search($query) : [];

        return view('public.search', [
            'query' => $query,
            'groups' => $groups,
            'total' => array_sum(array_map(fn (array $group) => count($group['items']), $groups)),
        ]);
    }

    /**
     * @return list<array{label: string, icon: string, items: list<array{title: string, text: ?string, url: string, meta: ?string}>}>
     */
    private function search(string $term): array
    {
        $like = '%'.addcslashes($term, '%_\\').'%';
        $matches = fn (array $columns) => function (Builder $query) use ($columns, $like) {
            foreach ($columns as $column) {
                $query->orWhere($column, 'like', $like);
            }
        };

        $groups = [
            ['Halaman', 'layout-dashboard', $this->pages($term)],
            ['Berita & artikel', 'newspaper', Post::published()->where($matches(['title', 'excerpt', 'body']))->latest('published_at')->take(self::PER_GROUP)->get()
                ->map(fn (Post $post) => $this->item($post->title, $post->excerpt ?: strip_tags($post->body), route('news.show', $post), tanggal($post->published_at, 'd M Y')))],
            ['Agenda', 'calendar-days', Event::where('is_public', true)->where($matches(['title', 'description', 'location']))->latest('start_at')->take(self::PER_GROUP)->get()
                ->map(fn (Event $event) => $this->item($event->title, $event->description, route('agenda', ['bulan' => $event->start_at->format('Y-m')]), tanggal($event->start_at, 'd M Y')))],
            ['Kegiatan anak', 'palette', SchoolProgram::published()->where($matches(['title', 'description']))->orderBy('sort')->take(self::PER_GROUP)->get()
                ->map(fn (SchoolProgram $program) => $this->item($program->title, $program->description, route('site.activities', ['frekuensi' => $program->frequency]), SchoolProgram::FREQUENCIES[$program->frequency] ?? null))],
            ['Materi pembelajaran', 'book-open', LearningMaterial::public()->with('classGroup')->whereHas('classGroup', fn ($group) => $group->where('is_active', true))
                ->where($matches(['title', 'description']))->orderBy('sort')->take(self::PER_GROUP)->get()
                ->map(fn (LearningMaterial $material) => $this->item($material->title, $material->description, route('site.learning.show', $material->classGroup), $material->classGroup->name))],
            ['Dokumen sekolah', 'file-text', PublicDocument::published()->where($matches(['title', 'description', 'category']))->orderBy('sort')->take(self::PER_GROUP)->get()
                ->map(fn (PublicDocument $document) => $this->item($document->title, $document->description, route('site.documents', ['cari' => $document->title]), $document->category))],
            ['Sarana & fasilitas', 'building-2', Facility::published()->where($matches(['name', 'description']))->orderBy('sort')->take(self::PER_GROUP)->get()
                ->map(fn (Facility $facility) => $this->item($facility->name, $facility->description, route('profile.facilities'), null))],
            ['Prestasi', 'trophy', Achievement::published()->where($matches(['title', 'description', 'achiever']))->orderByDesc('year')->take(self::PER_GROUP)->get()
                ->map(fn (Achievement $achievement) => $this->item($achievement->title, $achievement->achiever, route('profile.achievements'), (string) $achievement->year))],
            ['Pertanyaan umum', 'circle-help', Faq::where($matches(['question', 'answer']))->orderBy('sort')->take(self::PER_GROUP)->get()
                ->map(fn (Faq $faq) => $this->item($faq->question, $faq->answer, route('faq').'#faq-'.$faq->id, $faq->topic))],
        ];

        return array_values(array_filter(array_map(
            fn (array $group) => ['label' => $group[0], 'icon' => $group[1], 'items' => collect($group[2])->values()->all()],
            $groups,
        ), fn (array $group) => $group['items'] !== []));
    }

    /**
     * Halaman menu website yang namanya cocok (mis. "lokasi", "ppdb").
     *
     * @return list<array{title: string, text: ?string, url: string, meta: ?string}>
     */
    private function pages(string $term): array
    {
        $pages = [['label' => 'Pendaftaran PPDB', 'url' => route('ppdb.info')], ['label' => 'Cek status pendaftaran PPDB', 'url' => route('ppdb.status')]];
        foreach (SiteMenu::main() as $item) {
            $pages = [...$pages, ...($item['children'] ?: [['label' => $item['label'], 'url' => $item['url']]])];
        }

        return collect($pages)
            ->filter(fn (array $page) => Str::contains($page['label'], $term, ignoreCase: true))
            ->map(fn (array $page) => $this->item($page['label'], null, $page['url'], null))
            ->unique('url')->values()->all();
    }

    /** @return array{title: string, text: ?string, url: string, meta: ?string} */
    private function item(string $title, ?string $text, string $url, ?string $meta): array
    {
        return ['title' => $title, 'text' => $text ? Str::limit(Str::squish(strip_tags($text)), 160) : null, 'url' => $url, 'meta' => $meta];
    }
}
