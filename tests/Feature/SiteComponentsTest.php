<?php

namespace Tests\Feature;

use Database\Seeders\CoreSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Komponen sistem desain publik (Tahap 2), penjaga ikon, dan penjaga konten referensi.
 */
class SiteComponentsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Teks khas website referensi yang tidak boleh masuk ke proyek (nama sekolah, orang, alamat, domain, slogan).
     */
    private const REFERENCE_STRINGS = [
        'annisa', 'nurhaliza', 'cilodong', 'sukamaju', 'depok', 'melati no', '69912345', 'rahma aulia',
        'ayuningtyas', 'sri wahyuni', 'himpaudi', 'tumbuh ceria, belajar bermakna', 'rumah kedua', 'rf.gd',
    ];

    public function test_component_catalog_renders_every_new_component(): void
    {
        $this->seed(CoreSeeder::class);

        $this->get(route('site.components'))
            ->assertOk()
            ->assertSee('Katalog komponen website')
            ->assertSee('Kalender Pendidikan Tahun Ajaran Ini')
            ->assertSee('kali diunduh')
            ->assertSee('Tingkat Kecamatan')
            ->assertSee('Pentas akhir tahun')
            ->assertSee('Orang tua Kelompok A')
            ->assertSee('Tenaga kependidikan')
            ->assertSee('Kurikulum Merdeka PAUD');
    }

    public function test_person_shows_photo_or_stable_pastel_initials(): void
    {
        $first = (string) $this->blade('<x-site.person name="Siti Aminah" />');
        $again = (string) $this->blade('<x-site.person name="Siti Aminah" size="xl" />');

        $this->assertStringContainsString('>SA</span>', $first);
        preg_match('/bg-[^ ]+/', $first, $tone);
        $this->assertStringContainsString($tone[0], $again, 'Nama yang sama selalu berwarna sama.');

        $this->blade('<x-site.person name="Nur Hidayah" photo="/storage/avatars/a-thumb.webp" />')
            ->assertSee('src="/storage/avatars/a-thumb.webp"', false)
            ->assertSee('alt="Nur Hidayah"', false);
    }

    public function test_doc_row_info_strip_and_section_title(): void
    {
        $this->blade('<x-site.doc-row title="Program Semester" href="/unduh/1" type="pdf" :updated="now()" :downloads="12" />')
            ->assertSee('PDF')
            ->assertSee('12 kali diunduh')
            ->assertSee('aria-label="Unduh Program Semester"', false);

        $this->blade('<x-site.info-strip :items="[[\'icon\' => \'id-card\', \'label\' => \'NPSN\', \'value\' => \'123\'], [\'icon\' => \'book-open\', \'label\' => \'Kurikulum\', \'value\' => null]]" />')
            ->assertSee('NPSN')
            ->assertDontSee('Kurikulum');

        $this->blade('<x-site.section-title title="Berita terbaru" href="/berita" />')
            ->assertSee('Berita terbaru')
            ->assertSee('Lihat semua')
            ->assertSee('href="/berita"', false);
    }

    public function test_polaroid_and_timeline_fall_back_to_illustrations_without_images(): void
    {
        $this->blade('<x-site.polaroid caption="Kunjungan kebun" icon="sprout" />')
            ->assertSee('Kunjungan kebun')
            ->assertSee('bg-titik-coklat', false)
            ->assertDontSee('<img', false);

        $this->blade('<x-site.timeline :items="[[\'title\' => \'Juara Mewarnai\', \'eyebrow\' => \'2026 · Kecamatan\']]" />')
            ->assertSee('Juara Mewarnai')
            ->assertSee('bg-titik-coklat', false)
            ->assertDontSee('<img', false);
    }

    public function test_existing_public_pages_use_the_new_section_titles(): void
    {
        $this->seed([CoreSeeder::class, DemoSeeder::class]);

        foreach (['profile.history' => 'Sejarah berdirinya', 'profile.facilities' => 'Prasarana', 'ppdb.info' => 'Alur pendaftaran'] as $route => $heading) {
            $this->get(route($route))->assertOk()->assertSee($heading)->assertSee('leading-[1.08] font-extrabold', false);
        }

        $this->get(route('profile.structure'))->assertSee('Pimpinan');
    }

    /** Ikon yang tidak ada diam-diam diganti lingkaran, jadi setiap nama ikon literal harus punya berkas SVG. */
    public function test_every_literal_icon_name_has_an_svg_file(): void
    {
        $available = collect(File::files(resource_path('svg/icons')))->map(fn ($file) => $file->getFilenameWithoutExtension())->flip();
        $patterns = ['/<x-icon[^>]*?\bname="([a-z0-9-]+)"/', '/(?<![:\w-])icon="([a-z0-9-]+)"/', "/'icon' => '([a-z0-9-]+)'/"];

        $missing = [];
        foreach ([resource_path('views'), app_path(), config_path()] as $directory) {
            foreach (File::allFiles($directory) as $file) {
                $contents = $file->getContents();
                foreach ($patterns as $pattern) {
                    preg_match_all($pattern, $contents, $matches);
                    foreach ($matches[1] as $icon) {
                        if (! $available->has($icon)) {
                            $missing[] = $icon.' ('.$file->getRelativePathname().')';
                        }
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)));
    }

    /** Tata letak boleh meniru referensi, tetapi teks/nama/alamatnya tidak boleh ikut masuk ke proyek. */
    public function test_no_reference_site_content_in_the_project(): void
    {
        $found = [];
        foreach ([resource_path(), database_path('seeders'), config_path(), app_path(), base_path('lang')] as $directory) {
            foreach (File::allFiles($directory) as $file) {
                if (! in_array($file->getExtension(), ['php', 'js', 'css', 'json', 'svg'], true)) {
                    continue;
                }
                $contents = mb_strtolower($file->getContents());
                foreach (self::REFERENCE_STRINGS as $needle) {
                    if (str_contains($contents, $needle)) {
                        $found[] = $needle.' ('.$file->getRelativePathname().')';
                    }
                }
            }
        }

        $this->assertSame([], $found);
    }
}
