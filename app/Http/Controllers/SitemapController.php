<?php

namespace App\Http\Controllers;

use App\Models\ClassGroup;
use App\Models\Post;
use App\Support\PublicCache;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

/** sitemap.xml & robots.txt untuk mesin pencari. Hanya halaman publik; back office, login, dan portal tidak dicantumkan. */
class SitemapController extends Controller
{
    /** Halaman tetap website publik: nama rute => [changefreq, priority]. Rute yang belum ada dilewati. */
    private const STATIC_ROUTES = [
        'home' => ['daily', '1.0'],
        'profile.history' => ['monthly', '0.8'], 'profile.vision' => ['monthly', '0.7'], 'profile.structure' => ['monthly', '0.6'],
        'profile.facilities' => ['monthly', '0.6'], 'profile.achievements' => ['monthly', '0.6'], 'profile.partners' => ['monthly', '0.5'],
        'teachers' => ['monthly', '0.7'],
        'site.activities' => ['monthly', '0.7'], 'site.learning' => ['weekly', '0.7'], 'agenda' => ['weekly', '0.8'], 'site.documents' => ['monthly', '0.6'],
        'news.index' => ['daily', '0.8'], 'site.announcements' => ['daily', '0.7'], 'gallery' => ['weekly', '0.6'], 'site.transparency' => ['monthly', '0.5'],
        'contact' => ['yearly', '0.6'], 'site.location' => ['yearly', '0.5'], 'site.feedback' => ['yearly', '0.4'], 'faq' => ['monthly', '0.6'],
        'ppdb.info' => ['weekly', '0.9'], 'ppdb.status' => ['yearly', '0.3'],
    ];

    public function sitemap(): Response
    {
        $urls = PublicCache::remember('sitemap', function () {
            $urls = [];
            foreach (self::STATIC_ROUTES as $name => [$frequency, $priority]) {
                if (Route::has($name)) {
                    $urls[] = ['loc' => route($name), 'lastmod' => null, 'changefreq' => $frequency, 'priority' => $priority];
                }
            }
            foreach (ClassGroup::where('is_active', true)->orderBy('age_min')->get() as $group) {
                $urls[] = ['loc' => route('site.learning.show', $group), 'lastmod' => $group->updated_at?->toAtomString(), 'changefreq' => 'weekly', 'priority' => '0.6'];
            }
            foreach (Post::published()->latest('published_at')->get(['id', 'slug', 'updated_at']) as $post) {
                $urls[] = ['loc' => route('news.show', $post), 'lastmod' => $post->updated_at?->toAtomString(), 'changefreq' => 'monthly', 'priority' => '0.6'];
            }

            return $urls;
        }, 60);

        return response()->view('seo.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = app()->environment('production')
            ? ['User-agent: *', 'Disallow: /app', 'Disallow: /login', 'Disallow: /lupa-password', 'Disallow: /reset-password', 'Disallow: /kios', 'Disallow: /presensi', 'Disallow: /cari', '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
