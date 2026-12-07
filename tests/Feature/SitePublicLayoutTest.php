<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\CoreSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Layout publik "buku tulis ceria": semua halaman memakai topbar, navbar, page-hero, dan footer baru. */
class SitePublicLayoutTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, string> rute => judul halaman di page-hero */
    private const INNER_PAGES = [
        'profile.history' => 'Profil',
        'site.activities' => 'anak',
        'site.learning' => 'per kelas',
        'site.documents' => 'sekolah',
        'teachers' => 'tenaga kependidikan',
        'news.index' => 'Berita & artikel',
        'gallery' => 'Galeri kegiatan',
        'agenda' => 'kalender pendidikan',
        'contact' => 'Hubungi kami',
        'faq' => 'Pertanyaan umum',
        'site.location' => 'Rute dari lokasi saya',
        'site.feedback' => 'Saran & pengaduan',
        'site.search' => 'Hasil pencarian',
        'ppdb.info' => 'Penerimaan Peserta Didik Baru',
        'ppdb.status' => 'Cek status pendaftaran',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CoreSeeder::class, DemoSeeder::class]);
    }

    public function test_every_public_page_renders_the_shared_site_chrome(): void
    {
        foreach (['home', 'ppdb.register', ...array_keys(self::INNER_PAGES)] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('Lewati ke konten')
                ->assertSee('Daftar PPDB')
                ->assertSee('aria-controls="menu-informasi"', false)
                ->assertSee('Sistem Informasi Manajemen PAUD');
        }
    }

    public function test_inner_pages_use_cocoa_page_hero_with_breadcrumb(): void
    {
        foreach (self::INNER_PAGES as $route => $heading) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('bg-kakao text-krim', false)
                ->assertSee('aria-label="Breadcrumb"', false)
                ->assertSee($heading);
        }
    }

    public function test_top_info_strip_shows_opening_hours(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('bg-kakao text-xs font-bold', false)
            ->assertSee(setting('opening_hours'));
    }

    public function test_mobile_bottom_navigation_links_main_pages_and_marks_the_active_one(): void
    {
        $this->get(route('news.index'))
            ->assertOk()
            ->assertSee('aria-label="Navigasi cepat"', false)
            ->assertSee(route('profile.history'), false)
            ->assertSee(route('gallery'), false)
            ->assertSee(route('ppdb.info'), false)
            ->assertSeeInOrder(['aria-label="Navigasi cepat"', 'href="'.route('news.index').'"', 'aria-current="page"', '<span>Berita</span>', 'PPDB'], false);
    }

    public function test_login_button_switches_to_dashboard_for_signed_in_users(): void
    {
        $this->get(route('home'))->assertSee('Masuk')->assertDontSee('>Dashboard', false);

        $this->actingAs(User::where('email', 'tu@sps.test')->sole())
            ->get(route('home'))
            ->assertSee(route('dashboard'));
    }

    public function test_footer_shows_tiktok_only_when_configured(): void
    {
        $this->get(route('home'))->assertDontSee('aria-label="TikTok', false);

        Setting::put(['tiktok' => 'https://www.tiktok.com/@spsnurulsalam']);

        $this->get(route('home'))
            ->assertSee('aria-label="TikTok', false)
            ->assertSee('https://www.tiktok.com/@spsnurulsalam');
    }
}
