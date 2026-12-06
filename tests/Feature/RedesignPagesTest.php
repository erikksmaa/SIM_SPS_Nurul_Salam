<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CoreSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Halaman hasil redesign Design System v2.0 tampil tanpa galat dan bebas emoji, untuk publik, setiap peran pegawai, dan wali. */
class RedesignPagesTest extends TestCase
{
    use RefreshDatabase;

    private const EMOJI_PATTERN = '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}]/u';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CoreSeeder::class, DemoSeeder::class]);
    }

    public function test_public_pages_render_with_new_header_and_without_emoji(): void
    {
        foreach (['home', 'gallery', 'ppdb.info', 'site.activities', 'profile.history', 'contact', 'login'] as $route) {
            $response = $this->get(route($route))->assertOk();

            $this->assertDoesNotMatchRegularExpression(self::EMOJI_PATTERN, $response->getContent(), "Emoji ditemukan di halaman {$route}");
        }

        $this->get(route('home'))
            ->assertSee('Masuk')
            ->assertSee('Sambutan kepala sekolah')
            ->assertSee('Kelas sesuai tahap usia')
            ->assertSee('images/logo-sps-nurul-salam', false);
    }

    public function test_dashboard_renders_redesigned_layout_for_every_staff_role(): void
    {
        foreach (['admin', 'kepsek', 'guru', 'tu', 'bendahara'] as $role) {
            $user = User::where('email', "{$role}@sps.test")->sole();

            $response = $this->actingAs($user)->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Selamat Datang di')
                ->assertSee('Cari peserta didik', false);

            $this->assertDoesNotMatchRegularExpression(self::EMOJI_PATTERN, $response->getContent(), "Emoji ditemukan di dashboard {$role}");
        }
    }

    public function test_topbar_search_sends_query_to_student_list(): void
    {
        $tu = User::where('email', 'tu@sps.test')->sole();

        $this->actingAs($tu)->get(route('students.index', ['cari' => 'Aisyah']))->assertOk()->assertSee('Cari: “Aisyah”');
    }

    public function test_parent_portal_renders_icons_instead_of_emoji(): void
    {
        $parent = User::where('email', 'wali@sps.test')->sole();

        foreach (['parent.home', 'parent.activities', 'parent.attendance', 'parent.development', 'parent.bills'] as $route) {
            $response = $this->actingAs($parent)->get(route($route))
                ->assertOk()
                ->assertDontSee('Cari peserta didik', false);

            $this->assertDoesNotMatchRegularExpression(self::EMOJI_PATTERN, $response->getContent(), "Emoji ditemukan di halaman {$route}");
        }
    }
}
