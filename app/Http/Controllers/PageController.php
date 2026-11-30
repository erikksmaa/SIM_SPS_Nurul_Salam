<?php

namespace App\Http\Controllers;

use App\Models\ClassGroup;
use App\Models\Employee;
use App\Models\Event;
use App\Models\Faq;
use App\Models\GalleryPhoto;
use App\Models\Post;
use App\Models\PpdbPeriod;
use App\Models\Student;
use App\Models\Testimonial;
use Illuminate\Support\Facades\Cache;

/**
 * Halaman website publik (konten diambil dari data operasional sekolah).
 */
class PageController extends Controller
{
    public function home()
    {
        $stats = Cache::remember('public.stats', now()->addHour(), fn () => [
            'students' => Student::active()->count(),
            'teachers' => Employee::whereHas('user', fn ($q) => $q->where('role', 'guru')->where('is_active', true))->count(),
            'groups' => ClassGroup::where('is_active', true)->count(),
        ]);

        return view('public.home', [
            'period' => PpdbPeriod::open(),
            'posts' => Post::published()->latest('published_at')->take(3)->get(),
            'events' => Event::where('is_public', true)->upcoming()->take(4)->get(),
            'testimonials' => Testimonial::where('is_published', true)->latest()->take(3)->get(),
            'programs' => $this->programList(),
            'stats' => $stats,
        ]);
    }

    public function about()
    {
        $teachers = Employee::with('user')
            ->whereHas('user', fn ($q) => $q->whereIn('role', ['kepsek', 'guru'])->where('is_active', true))
            ->get()
            ->sortBy(fn ($e) => $e->user->role === 'kepsek' ? 0 : 1);

        return view('public.about', compact('teachers'));
    }

    public function programs()
    {
        return view('public.programs', [
            'programs' => $this->programList(),
            'groups' => ClassGroup::where('is_active', true)->orderBy('age_min')->get(),
            'facilities' => array_filter(explode("\n", (string) setting('facilities'))),
        ]);
    }

    public function newsShow(Post $post)
    {
        abort_unless($post->is_published && $post->published_at <= now(), 404);

        return view('public.news-show', [
            'post' => $post,
            'related' => Post::published()->whereKeyNot($post->id)->latest('published_at')->take(3)->get(),
        ]);
    }

    public function gallery()
    {
        $photos = GalleryPhoto::where('is_published', true)->latest('taken_at')->latest()->get();

        return view('public.gallery', [
            'albums' => $photos->groupBy('album'),
        ]);
    }

    public function agenda()
    {
        $events = Event::where('is_public', true)
            ->where('start_at', '>=', now()->startOfMonth())
            ->orderBy('start_at')
            ->get()
            ->groupBy(fn ($e) => $e->start_at->translatedFormat('F Y'));

        return view('public.agenda', compact('events'));
    }

    public function faq()
    {
        return view('public.faq', ['faqs' => Faq::orderBy('sort')->get()]);
    }

    public function contact()
    {
        return view('public.contact');
    }

    public function ppdb()
    {
        return view('public.ppdb', [
            'period' => PpdbPeriod::open() ?? PpdbPeriod::where('is_active', true)->latest('start_date')->first(),
            'faqs' => Faq::orderBy('sort')->take(4)->get(),
        ]);
    }

    /** Program diambil dari pengaturan: satu baris per program, format "Nama|Deskripsi" */
    private function programList(): array
    {
        return collect(explode("\n", (string) setting('programs')))
            ->filter()
            ->map(fn ($line) => array_pad(explode('|', $line, 2), 2, ''))
            ->map(fn ($p) => ['name' => trim($p[0]), 'description' => trim($p[1])])
            ->values()
            ->all();
    }
}
