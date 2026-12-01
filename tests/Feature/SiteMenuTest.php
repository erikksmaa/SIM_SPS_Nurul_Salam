<?php

namespace Tests\Feature;

use App\Support\SiteMenu;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Menu publik hanya menautkan rute yang ada, dan item baru muncul otomatis saat rutenya didaftarkan. */
class SiteMenuTest extends TestCase
{
    public function test_menu_and_footer_only_link_to_registered_routes(): void
    {
        $registeredUrls = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => url($route->uri()))
            ->all();

        $menuUrls = collect(SiteMenu::main())
            ->flatMap(fn (array $item) => $item['children'] ? array_column($item['children'], 'url') : [$item['url']]);
        $footerUrls = collect(SiteMenu::footer())->flatten(1)->pluck('url');

        foreach ($menuUrls->merge($footerUrls) as $url) {
            $this->assertContains($url, $registeredUrls, "Tautan menu {$url} tidak punya rute.");
        }
    }

    public function test_pages_from_later_stages_stay_hidden_until_their_route_exists(): void
    {
        $labels = $this->labels();

        $this->assertNotContains('Guru & staf', $labels);
        $this->assertNotContains('Sejarah & identitas', $labels);
        $this->assertContains('Profil sekolah', $labels);
    }

    public function test_new_routes_appear_and_replace_interim_items(): void
    {
        Route::get('/uji/guru-dan-staf', fn () => 'ok')->name('teachers');
        Route::get('/uji/profil/sejarah', fn () => 'ok')->name('profile.history');
        Route::getRoutes()->refreshNameLookups();

        $labels = $this->labels();

        $this->assertContains('Guru & staf', $labels);
        $this->assertContains('Sejarah & identitas', $labels);
        $this->assertNotContains('Profil sekolah', $labels, 'Item sementara harus hilang saat penggantinya tersedia.');
    }

    public function test_dropdown_is_active_when_one_of_its_pages_is_open(): void
    {
        $this->get(route('news.index'));

        $informasi = collect(SiteMenu::main())->firstWhere('label', 'Informasi');

        $this->assertTrue($informasi['active']);
        $this->assertTrue(collect($informasi['children'])->firstWhere('label', 'Berita & artikel')['active']);
    }

    /**
     * @return list<string>
     */
    private function labels(): array
    {
        return collect(SiteMenu::main())
            ->flatMap(fn (array $item) => [$item['label'], ...array_column($item['children'], 'label')])
            ->all();
    }
}
