<?php

namespace Tests\Feature;

use App\Livewire\Cms\Documents;
use App\Livewire\Cms\Events;
use App\Livewire\Cms\SchoolPrograms;
use App\Livewire\Learning\Materials;
use App\Models\ClassGroup;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\LearningMaterial;
use App\Models\PublicDocument;
use App\Models\SchoolProgram;
use App\Models\User;
use Database\Seeders\CoreSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Tahap 5 website publik: menu Akademik (kegiatan anak, pembelajaran per kelas, agenda, dokumen) dan CMS-nya. */
class AcademicPagesTest extends TestCase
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

    public function test_activities_page_filters_by_frequency_and_hides_unpublished(): void
    {
        SchoolProgram::where('title', 'Circle time')->update(['is_published' => false]);

        $this->get(route('site.activities'))->assertOk()
            ->assertSee('Main sentra')->assertDontSee('Circle time')->assertDontSee('Senam ceria')
            ->assertSee('aria-current="page"', false);
        $this->get(route('site.activities', ['frekuensi' => 'tahunan']))->assertOk()->assertSee('Pentas akhir tahun')->assertDontSee('Main sentra');
        $this->get(route('site.activities', ['frekuensi' => 'ngawur']))->assertOk()->assertSee('Main sentra');
        $this->get('/program')->assertStatus(301)->assertRedirect(route('site.activities'));
    }

    public function test_learning_pages_show_only_public_materials(): void
    {
        $group = ClassGroup::where('is_active', true)->orderBy('age_min')->firstOrFail();

        $this->get(route('site.learning'))->assertOk()
            ->assertSee($group->name)->assertSee($group->short_code)
            ->assertSee('3 materi pembelajaran');

        $this->get(route('site.learning.show', $group))->assertOk()
            ->assertSee('Alur Tujuan Pembelajaran '.$group->name)
            ->assertSee('youtube-nocookie.com/embed/aBcDeFgHiJk', false)
            ->assertDontSee('RPPH minggu pertama')
            ->assertDontSee('Kartu gambar kegiatan di rumah');

        $this->get(route('site.learning.show', [$group, 'jenis' => 'video']))->assertSee('Lagu gerak')->assertDontSee('Alur Tujuan Pembelajaran');

        ClassGroup::whereKey($group->id)->update(['is_active' => false]);
        $this->get(route('site.learning.show', $group))->assertNotFound();
    }

    public function test_material_files_respect_visibility(): void
    {
        $public = LearningMaterial::where('visibility', 'publik')->whereNotNull('file_path')->firstOrFail();
        $internal = LearningMaterial::where('visibility', 'internal')->whereNotNull('file_path')->firstOrFail();
        $forParents = LearningMaterial::where('visibility', 'wali')->whereNotNull('file_path')->firstOrFail();

        $this->get(route('site.learning.file', $public))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('site.learning.file', $internal))->assertForbidden();
        $this->get(route('site.learning.file', $forParents))->assertForbidden();

        $this->actingAs($this->user('guru'))->get(route('site.learning.file', $internal))->assertOk();

        $parent = $this->user('wali');
        $childGroups = $parent->children()->pluck('class_group_id');
        $ownGroup = LearningMaterial::where('visibility', 'wali')->whereIn('class_group_id', $childGroups)->firstOrFail();
        $otherGroup = LearningMaterial::where('visibility', 'wali')->whereNotIn('class_group_id', $childGroups)->first();
        $this->actingAs($parent)->get(route('site.learning.file', $ownGroup))->assertOk();
        if ($otherGroup) {
            $this->actingAs($parent)->get(route('site.learning.file', $otherGroup))->assertForbidden();
        }
        $this->actingAs($parent)->get(route('site.learning.file', $internal))->assertForbidden();
    }

    public function test_agenda_calendar_shows_public_events_with_categories(): void
    {
        $category = EventCategory::where('name', 'Parenting')->sole();
        Event::create(['title' => 'Kelas parenting gizi', 'type' => 'pertemuan_wali', 'event_category_id' => $category->id, 'start_at' => now()->startOfMonth()->addDays(10)->setTime(8, 0), 'is_public' => true]);
        Event::create(['title' => 'Rapat internal guru', 'type' => 'rapat', 'start_at' => now()->startOfMonth()->addDays(11)->setTime(13, 0), 'is_public' => false]);

        $this->get(route('agenda'))->assertOk()
            ->assertSee(now()->translatedFormat('F Y'))
            ->assertSee('Kelas parenting gizi')
            ->assertDontSee('Rapat internal guru')
            ->assertSeeInOrder(['Keterangan', 'Kegiatan Sekolah', 'Kalender Pendidikan', 'Libur', 'Parenting', 'Outing Class', 'Wisuda'])
            ->assertSee('Daftar agenda bulan ini')
            ->assertSee($category->color, false);

        $next = now()->addMonth();
        $this->get(route('agenda', ['bulan' => $next->format('Y-m')]))->assertOk()->assertSee($next->translatedFormat('F Y'));
        $this->get(route('agenda', ['bulan' => '2026-13']))->assertOk()->assertSee(now()->translatedFormat('F Y'));
    }

    public function test_documents_page_groups_filters_and_counts_downloads(): void
    {
        $this->get(route('site.documents'))->assertOk()
            ->assertSeeInOrder(['KOSP', 'Kurikulum Operasional Satuan Pendidikan', 'Kalender Pendidikan', 'Form Administrasi'])
            ->assertSee('44 kali diunduh');
        $this->get(route('site.documents', ['kategori' => 'KOSP']))->assertSee('Kurikulum Operasional')->assertDontSee('Formulir Izin Tidak Masuk');
        $this->get(route('site.documents', ['cari' => 'izin']))->assertSee('Formulir Izin Tidak Masuk')->assertDontSee('Kurikulum Operasional');

        $document = PublicDocument::where('title', 'Formulir Izin Tidak Masuk')->sole();
        $this->get(route('site.documents.download', $document))->assertOk()->assertDownload($document->file_name);
        $this->assertSame(45, $document->fresh()->download_count);

        $document->update(['is_published' => false]);
        $this->get(route('site.documents.download', $document))->assertNotFound();
        $this->get(route('site.documents'))->assertDontSee('Formulir Izin Tidak Masuk');
    }

    public function test_cms_pages_follow_the_permission_matrix(): void
    {
        foreach (['cms.programs', 'cms.documents'] as $route) {
            foreach (['admin', 'tu', 'kepsek'] as $role) {
                $this->actingAs($this->user($role))->get(route($route))->assertOk();
            }
            foreach (['guru', 'bendahara', 'wali'] as $role) {
                $this->actingAs($this->user($role))->get(route($route))->assertForbidden();
            }
        }
        foreach (['guru', 'tu', 'kepsek'] as $role) {
            $this->actingAs($this->user($role))->get(route('learning.materials'))->assertOk();
        }
        $this->actingAs($this->user('bendahara'))->get(route('learning.materials'))->assertForbidden();
    }

    public function test_teacher_manages_materials_only_for_taught_groups(): void
    {
        Storage::fake('local');
        $teacher = $this->user('guru');
        $taught = $teacher->teachingGroups()->pluck('class_groups.id');
        $other = ClassGroup::where('is_active', true)->whereNotIn('id', $taught)->firstOrFail();

        Livewire::actingAs($teacher)->test(Materials::class)
            ->call('create')
            ->set('form.class_group_id', $other->id)
            ->set('form.title', 'Materi kelas lain')
            ->call('save')
            ->assertHasErrors('form.class_group_id');

        Livewire::actingAs($teacher)->test(Materials::class)
            ->call('create')
            ->set('form.class_group_id', $taught->first())
            ->set('form.title', 'Modul tema Air')
            ->set('form.visibility', 'publik')
            ->set('file', UploadedFile::fake()->create('modul-air.pdf', 50, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors();

        $material = LearningMaterial::where('title', 'Modul tema Air')->sole();
        $this->assertSame('modul-air.pdf', $material->file_name);
        Storage::disk('local')->assertExists($material->file_path);

        $otherMaterial = LearningMaterial::where('class_group_id', $other->id)->firstOrFail();
        Livewire::actingAs($teacher)->test(Materials::class)->call('edit', $otherMaterial->id)->assertNotFound();
        $this->assertFalse(Livewire::actingAs($teacher)->test(Materials::class)->viewData('materials')->contains('id', $otherMaterial->id));
    }

    public function test_programs_and_documents_crud(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $tu = $this->user('tu');

        Livewire::actingAs($tu)->test(SchoolPrograms::class)
            ->call('create')->set('form.title', 'Berkebun bersama')->set('form.frequency', 'mingguan')
            ->set('photo', UploadedFile::fake()->image('kebun.jpg', 1200, 800))
            ->call('save')->assertHasNoErrors();
        $program = SchoolProgram::where('title', 'Berkebun bersama')->sole();
        $this->assertStringEndsWith('.webp', $program->photo);
        $this->get(route('site.activities', ['frekuensi' => 'mingguan']))->assertSee('Berkebun bersama');

        Livewire::actingAs($tu)->test(Documents::class)
            ->call('create')->set('form.title', 'SOP Penjemputan Anak')->set('form.category', 'SOP & Tata Tertib')
            ->call('save')->assertHasErrors('file')
            ->set('file', UploadedFile::fake()->create('sop-jemput.pdf', 30, 'application/pdf'))
            ->call('save')->assertHasNoErrors();
        $document = PublicDocument::where('title', 'SOP Penjemputan Anak')->sole();
        Storage::disk('local')->assertExists($document->file_path);
        Storage::disk('public')->assertMissing($document->file_path);

        Livewire::actingAs($tu)->test(Documents::class)->call('delete', $document->id);
        Storage::disk('local')->assertMissing($document->file_path);
    }

    public function test_event_categories_are_managed_from_the_agenda_page(): void
    {
        Livewire::actingAs($this->user('tu'))->test(Events::class)
            ->call('manageCategories')
            ->call('addCategory')
            ->set('categories.6', ['id' => null, 'name' => 'Lomba', 'color' => '#00aa88'])
            ->call('saveCategories')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('event_categories', ['name' => 'Lomba', 'color' => '#00aa88']);
        $this->get(route('agenda'))->assertSee('Lomba');

        Livewire::actingAs($this->user('tu'))->test(Events::class)
            ->call('create')->set('form.title', 'Lomba mewarnai')->set('form.event_category_id', (string) EventCategory::where('name', 'Lomba')->value('id'))
            ->call('save')->assertHasNoErrors();
        $this->assertSame('Lomba', Event::where('title', 'Lomba mewarnai')->sole()->category->name);

        Livewire::actingAs($this->user('guru'))->test(Events::class)->call('manageCategories')->assertForbidden();
    }
}
