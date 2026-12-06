<?php

namespace Tests\Feature;

use App\Models\Achievement;
use App\Models\Announcement;
use App\Models\ClassGroup;
use App\Models\PpdbPeriod;
use App\Models\Setting;
use Database\Seeders\CoreSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Tahap 8 website publik: beranda baru dengan seksi sesuai referensi, terisi dari data sekolah. */
class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CoreSeeder::class, DemoSeeder::class]);
    }

    public function test_home_shows_every_section_in_reference_order(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSeeInOrder([
                'NPSN '.setting('npsn'),
                'Anak aktif',
                'Sambutan kepala sekolah',
                'Didampingi guru yang hangat',
                'Kelas sesuai tahap usia',
                'Program unggulan',
                'Cerita dari kelas',
                'Berita terbaru',
                'Agenda terdekat',
                'Prestasi sekolah',
                'Kata Ayah dan Bunda',
                'Bekerja sama dengan',
            ])
            ->assertSee(Str::beforeLast(setting('hero_title'), ' '))
            ->assertSee('<span class="text-madu">'.Str::afterLast(setting('hero_title'), ' ').'</span>', false)
            ->assertSee('Alumni')
            ->assertSee('Belajar lewat bermain, setiap hari')
            ->assertSee('aria-label="Slide 2"', false);
    }

    public function test_class_panels_show_description_and_seats(): void
    {
        $group = ClassGroup::where('is_active', true)->orderBy('age_min')->first();
        $group->update(['public_description' => 'Kelas mungil untuk petualang kecil.', 'capacity' => 20]);
        $filled = $group->students()->active()->count();

        $this->get(route('home'))->assertOk()
            ->assertSee('Kelas mungil untuk petualang kecil.')
            ->assertSee('Kursi terisi')
            ->assertSee("{$filled} / 20")
            ->assertSee(route('site.learning.show', $group), false);
    }

    public function test_only_public_announcements_appear(): void
    {
        Announcement::create(['title' => 'Libur Maulid untuk umum', 'body' => 'x', 'is_public' => true, 'is_urgent' => true, 'published_at' => now()->subHour()]);
        Announcement::create(['title' => 'Rapat internal wali kelas', 'body' => 'x', 'is_public' => false, 'published_at' => now()->subHour()]);

        $this->get(route('home'))->assertSee('Libur Maulid untuk umum')->assertDontSee('Rapat internal wali kelas')->assertSee('Penting');
    }

    public function test_content_changes_refresh_the_cached_home_page(): void
    {
        $this->get(route('home'))->assertOk();

        Achievement::create(['title' => 'Juara lomba kolase daun', 'year' => (int) date('Y') + 1, 'level' => 'kecamatan', 'is_published' => true]);
        $this->get(route('home'))->assertSee('Juara lomba kolase daun');

        Setting::put(['alumni_count' => '999']);
        $this->get(route('home'))->assertSee('999+');
    }

    /** Store produksi menyerialisasi isi cache dan menolak objek (cache.serializable_classes = false). */
    public function test_home_and_sitemap_work_with_a_serializing_cache_store(): void
    {
        $directory = storage_path('framework/cache/test-'.uniqid());
        config(['cache.default' => 'file', 'cache.stores.file.path' => $directory]);

        foreach (range(1, 2) as $attempt) {
            $this->get(route('home'))->assertOk()->assertSee('Kelas sesuai tahap usia');
            $this->get(route('sitemap'))->assertOk();
        }

        File::deleteDirectory($directory);
    }

    public function test_ppdb_call_to_action_follows_the_open_period(): void
    {
        $this->get(route('home'))->assertSee('Pendaftaran peserta didik baru sudah dibuka')->assertSee(route('ppdb.register'), false);

        PpdbPeriod::query()->update(['is_active' => false]);
        $this->get(route('home'))->assertSee('PPDB belum dibuka')->assertDontSee('sudah dibuka');
    }
}
