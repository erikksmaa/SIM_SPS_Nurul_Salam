<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Post;
use Database\Seeders\CoreSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tahap 9 website publik: meta & Open Graph per halaman, data terstruktur, sitemap.xml, robots.txt. */
class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CoreSeeder::class, DemoSeeder::class]);
    }

    public function test_pages_have_title_description_canonical_and_open_graph(): void
    {
        $this->get(route('contact'))->assertOk()
            ->assertSee('<title>Hubungi Kami — '.setting('school_full_name').'</title>', false)
            ->assertSee('<meta name="description" content="Alamat, telepon', false)
            ->assertSee('<link rel="canonical" href="'.route('contact').'">', false)
            ->assertSee('<meta property="og:url" content="'.route('contact').'">', false)
            ->assertSee('<meta property="og:locale" content="id_ID">', false)
            ->assertSee('property="og:image" content="http', false);
    }

    public function test_structured_data_for_school_news_and_events(): void
    {
        $this->get(route('home'))->assertSee('"@type":"Preschool"', false);

        $post = Post::published()->first();
        $this->get(route('news.show', $post))
            ->assertSee('"@type":"NewsArticle"', false)
            ->assertSee('<meta property="og:type" content="article">', false);

        Event::create(['title' => 'Pentas seni ceria', 'type' => 'kegiatan', 'start_at' => now()->addDays(3)->setTime(8, 0), 'is_public' => true]);
        $this->get(route('agenda'))->assertSee('"@type":"Event"', false)->assertSee('Pentas seni ceria');
    }

    public function test_sitemap_lists_public_pages_and_published_news_only(): void
    {
        $post = Post::published()->first();
        $draft = Post::create(['title' => 'Draf belum terbit', 'slug' => 'draf-belum-terbit', 'body' => 'x', 'is_published' => false]);

        $response = $this->get(route('sitemap'))->assertOk()->assertHeader('content-type', 'application/xml; charset=UTF-8');
        $xml = $response->getContent();

        foreach (['home', 'profile.history', 'teachers', 'agenda', 'site.documents', 'faq', 'site.location', 'ppdb.info'] as $route) {
            $this->assertStringContainsString('<loc>'.route($route).'</loc>', $xml);
        }
        $this->assertStringContainsString(route('news.show', $post), $xml);
        $this->assertStringNotContainsString(route('news.show', $draft), $xml);
        foreach ($this->locs($xml) as $loc) {
            $this->assertStringNotContainsString('/app/', (string) parse_url($loc, PHP_URL_PATH).'/');
        }
        $this->assertNotFalse(simplexml_load_string($xml));
    }

    public function test_robots_blocks_everything_outside_production_and_points_to_sitemap_in_production(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');

        $this->app->detectEnvironment(fn () => 'production');
        $this->get('/robots.txt')->assertOk()
            ->assertSee('Disallow: /app')
            ->assertSee('Sitemap: '.route('sitemap'));
    }

    /** @return list<string> */
    private function locs(string $xml): array
    {
        preg_match_all('#<loc>(.*?)</loc>#', $xml, $matches);

        return $matches[1];
    }
}
