<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings;
use App\Livewire\Cms\Achievements;
use App\Livewire\Cms\Facilities;
use App\Livewire\Cms\Partners;
use App\Livewire\Cms\SchoolProfile;
use App\Models\Achievement;
use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\Facility;
use App\Models\Partner;
use App\Models\Setting;
use App\Models\User;
use App\Services\MediaService;
use Database\Seeders\CoreSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Tahap 3 website publik: halaman Profil (6 tab) dan CMS-nya. */
class SchoolProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CoreSeeder::class, DemoSeeder::class]);
    }

    private function user(string $role): User
    {
        return User::where('email', "{$role}@sps.test")->sole();
    }

    public function test_old_profile_url_redirects_permanently_and_every_tab_renders(): void
    {
        $this->get('/profil')->assertStatus(301)->assertRedirect(route('profile.history'));
        $this->assertSame(url('/profil'), route('about'), 'Nama rute lama tetap bisa dipakai.');

        $expectations = [
            'profile.history' => ['Sejarah berdirinya', 'Legalitas sekolah', 'Terakreditasi B (Baik)', 'Identitas sekolah', 'Kurikulum Merdeka PAUD'],
            'profile.vision' => ['Visi', 'Tujuan sekolah', 'Nilai-nilai sekolah', 'Gembira', 'Budaya sekolah', 'Bermain Riang, Tumbuh Berakhlak'],
            'profile.structure' => ['Pimpinan', 'Siti Aminah, S.Pd.AUD', 'Pendidik', 'Tenaga kependidikan', 'Bendahara'],
            'profile.facilities' => ['Fasilitas', 'Prasarana', 'Sarana', 'Meja dan kursi anak', '60 unit', 'Kondisi:'],
            'profile.achievements' => ['Juara 2 Lomba Mewarnai Tingkat Kecamatan', 'Tingkat Kabupaten/Kota', 'Alya (Kelompok B)'],
            'profile.partners' => ['Puskesmas Kedungwuni', 'Program literasi', '2017 – sekarang'],
        ];

        foreach ($expectations as $route => $texts) {
            $response = $this->get(route($route))->assertOk()->assertSeeInOrder(['Profil', 'SPS Nurul Salam', 'Sejarah &amp; identitas', 'Mitra &amp; CSR'], false);
            foreach ($texts as $text) {
                $response->assertSee($text);
            }
            // Tab aktif ditandai untuk pembaca layar
            $response->assertSee('aria-current="page"', false);
        }
    }

    public function test_structure_shows_only_public_staff_without_private_data(): void
    {
        $teacher = $this->user('guru')->employee;
        $teacher->update(['nip' => '1987654321', 'birth_place' => 'Kota Rahasia', 'address' => 'Jalan Pribadi 7']);
        $this->user('guru2')->employee->update(['show_on_website' => false]);

        $this->get(route('profile.structure'))
            ->assertOk()
            ->assertSee('Nur Hidayah, S.Pd')
            ->assertDontSee('Ani Rahmawati')
            ->assertDontSee('Admin Sistem')
            ->assertDontSee('1987654321')
            ->assertDontSee('Kota Rahasia')
            ->assertDontSee('Jalan Pribadi 7')
            ->assertDontSee('guru@sps.test');

        // Tingkat bisa dipindah dari CMS: guru menjadi pimpinan
        $teacher->update(['org_level' => 'pimpinan']);
        $this->assertSame('pimpinan', $teacher->fresh()->orgLevel());
        $this->assertSame('tenaga_kependidikan', $this->user('tu')->employee->orgLevel());
    }

    public function test_hidden_items_are_not_shown_and_history_markdown_is_sanitized(): void
    {
        Facility::where('name', 'Meja dan kursi anak')->update(['is_published' => false]);
        Achievement::where('title', 'Guru Inspiratif PAUD Kecamatan')->update(['is_published' => false]);
        Partner::where('name', 'Posyandu Mawar Sidodadi')->update(['is_published' => false]);
        Setting::put(['history' => "Paragraf **tebal**.\n\n<script>alert('x')</script>\n\n[klik](javascript:alert(1))"]);

        $this->get(route('profile.facilities'))->assertDontSee('Meja dan kursi anak');
        $this->get(route('profile.achievements'))->assertDontSee('Guru Inspiratif PAUD Kecamatan');
        $this->get(route('profile.partners'))->assertDontSee('Posyandu Mawar Sidodadi');
        $this->get(route('profile.history'))
            ->assertSee('<strong>tebal</strong>', false)
            ->assertDontSee('<script>alert', false)
            ->assertDontSee('javascript:alert', false);
    }

    public function test_empty_profile_content_shows_friendly_states(): void
    {
        Facility::query()->delete();
        Achievement::query()->delete();
        Partner::query()->delete();

        $this->get(route('profile.facilities'))->assertOk()->assertSee('Data fasilitas belum tersedia');
        $this->get(route('profile.achievements'))->assertOk()->assertSee('Belum ada prestasi yang ditampilkan');
        $this->get(route('profile.partners'))->assertOk()->assertSee('Belum ada mitra yang ditampilkan');
    }

    public function test_old_facility_setting_is_moved_into_the_table_by_the_migration(): void
    {
        $migration = require database_path('migrations/2026_12_01_080515_move_facility_settings_to_facilities_table.php');
        Facility::query()->delete();
        DB::table('settings')->updateOrInsert(['key' => 'facilities'], ['value' => "Kolam pasir\nRuang musik\n\n"]);

        $migration->up();

        $this->assertSame(['Kolam pasir', 'Ruang musik'], Facility::orderBy('sort')->pluck('name')->all());
        $this->assertNull(DB::table('settings')->where('key', 'facilities')->value('value'));

        $migration->down();
        $this->assertSame("Kolam pasir\nRuang musik", DB::table('settings')->where('key', 'facilities')->value('value'));
    }

    public function test_cms_pages_follow_the_permission_matrix(): void
    {
        foreach (['cms.profile', 'cms.facilities', 'cms.achievements', 'cms.partners'] as $route) {
            foreach (['admin', 'tu', 'kepsek'] as $role) {
                $this->actingAs($this->user($role))->get(route($route))->assertOk();
            }
            foreach (['guru', 'bendahara', 'wali'] as $role) {
                $this->actingAs($this->user($role))->get(route($route))->assertForbidden();
            }
        }

        // Peran yang hanya boleh melihat tidak bisa menyimpan
        $this->user('tu')->roles->first()->revokePermissionTo(['fasilitas.kelola', 'profil_sekolah.kelola']);
        Livewire::actingAs($this->user('tu')->fresh())->test(Facilities::class)->call('create')->assertForbidden();
        Livewire::actingAs($this->user('tu')->fresh())->test(SchoolProfile::class)->call('saveVision')->assertForbidden();
    }

    public function test_school_profile_lists_are_saved_as_json_and_audited(): void
    {
        Livewire::actingAs($this->user('tu'))->test(SchoolProfile::class)
            ->set('tab', 'visi')
            ->set('fields.motto', 'Ceria setiap hari')
            ->set('lists.goals', ['Tujuan pertama', '  ', 'Tujuan kedua'])
            ->call('moveItem', 'goals', 2, -1)
            ->call('addItem', 'values')
            ->set('values', [['title' => 'Jujur', 'description' => 'Apa adanya'], ['title' => '', 'description' => 'kosong diabaikan']])
            ->call('saveVision')
            ->assertHasNoErrors();

        $this->assertSame(['Tujuan pertama', 'Tujuan kedua'], setting_list('goals'));
        $this->assertSame([['title' => 'Jujur', 'description' => 'Apa adanya']], setting_list('values'));
        $this->assertSame('Ceria setiap hari', setting('motto'));
        $this->get(route('profile.vision'))->assertSee('Ceria setiap hari')->assertSee('Tujuan kedua');

        $log = ActivityLog::latest('id')->firstOrFail();
        $this->assertStringContainsString('visi, misi & nilai', $log->description);
        $this->assertSame('Ceria setiap hari', $log->properties['new']['motto']);
    }

    public function test_structure_tab_saves_level_order_and_visibility(): void
    {
        $teacher = $this->user('guru2')->employee;

        Livewire::actingAs($this->user('kepsek'))->test(SchoolProfile::class)
            ->set('tab', 'struktur')
            ->assertSee('Ani Rahmawati')
            ->assertDontSee('Admin Sistem')
            ->set("structure.{$teacher->id}.level", 'tenaga_kependidikan')
            ->set("structure.{$teacher->id}.order", 9)
            ->set("structure.{$teacher->id}.show", false)
            ->call('saveStructure')
            ->assertHasNoErrors();

        $teacher->refresh();
        $this->assertSame(['tenaga_kependidikan', 9, false], [$teacher->org_level, $teacher->org_order, $teacher->show_on_website]);
    }

    public function test_facility_achievement_and_partner_crud_with_media(): void
    {
        Storage::fake('public');
        $tu = $this->user('tu');

        Livewire::actingAs($tu)->test(Facilities::class)
            ->call('create')
            ->set('form.name', 'Kebun sayur mini')
            ->set('form.group', 'sarana')
            ->set('form.units', 2)
            ->set('photo', UploadedFile::fake()->image('kebun.jpg', 1600, 1000))
            ->call('save')
            ->assertHasNoErrors();

        $facility = Facility::where('name', 'Kebun sayur mini')->sole();
        $this->assertStringEndsWith('.webp', $facility->photo);
        Storage::disk('public')->assertExists([$facility->photo, MediaService::thumbPath($facility->photo)]);
        $this->get(route('profile.facilities'))->assertSee('Kebun sayur mini');

        Livewire::actingAs($tu)->test(Achievements::class)
            ->call('create')->set('form.title', 'Juara Lomba Kolase')->set('form.year', 2026)->set('form.level', 'kabupaten')
            ->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('achievements', ['title' => 'Juara Lomba Kolase', 'level' => 'kabupaten']);

        Livewire::actingAs($tu)->test(Partners::class)
            ->call('create')->set('form.name', 'Klinik Tumbuh Kembang')->set('form.url', 'javascript:alert(1)')
            ->call('save')->assertHasErrors('form.url')
            ->set('form.url', 'https://contoh.test')->set('logo', UploadedFile::fake()->image('logo.png', 800, 800))
            ->call('save')->assertHasNoErrors();
        $partner = Partner::where('name', 'Klinik Tumbuh Kembang')->sole();
        $this->assertStringEndsWith('.webp', $partner->logo);

        Livewire::actingAs($tu)->test(Facilities::class)->call('delete', $facility->id);
        $this->assertModelMissing($facility);
        Storage::disk('public')->assertMissing([$facility->photo, MediaService::thumbPath($facility->photo)]);

        $this->assertTrue(ActivityLog::where('subject_type', $partner->getMorphClass())->where('subject_id', $partner->id)->exists(), 'Perubahan tercatat di audit.');
    }

    public function test_moved_fields_are_no_longer_in_settings_page(): void
    {
        Livewire::actingAs($this->user('admin'))->test(Settings::class)
            ->set('tab', 'website')
            ->assertSee('Website › Profil sekolah')
            ->assertDontSee('Sejarah singkat')
            ->assertSet('s.hero_title', setting('hero_title'));

        $this->assertArrayNotHasKey('vision', Settings::GROUPS['website']);
        $this->assertArrayNotHasKey('facilities', Settings::GROUPS['website']);
    }

    public function test_old_programs_url_redirects_and_facilities_live_on_the_profile(): void
    {
        $this->get(route('programs'))->assertStatus(301)->assertRedirect(route('site.activities'));
        $this->get(route('profile.facilities'))->assertSee('Ruang kelas yang cerah dan ramah anak');
        Employee::query()->update(['show_on_website' => false]);
        $this->get(route('profile.structure'))->assertSee('Struktur organisasi belum tersedia');
    }
}
