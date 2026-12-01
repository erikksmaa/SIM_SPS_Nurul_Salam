<?php

namespace Tests\Feature;

use App\Livewire\Learning\Observations;
use App\Models\DevelopmentAspect;
use App\Models\Observation;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\CoreSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Menu Observasi: guru mencatat (dengan/tanpa foto) dan menghapus; kepala sekolah hanya melihat.
 * Regresi: memilih foto HEIC/PDF dulu membuat halaman error karena pratinjau dibuat sebelum validasi.
 */
class ObservationsTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private int $studentId;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed([CoreSeeder::class, DemoSeeder::class]);

        $this->teacher = User::where('email', 'guru@sps.test')->sole();
        $groupId = $this->teacher->teachingGroups()->orderBy('age_min')->value('class_groups.id');
        $this->studentId = Student::active()->where('class_group_id', $groupId)->value('id');
    }

    public function test_teacher_can_browse_and_filter_observations(): void
    {
        $this->actingAs($this->teacher)->get(route('learning.observations'))->assertOk();

        Livewire::actingAs($this->teacher)->test(Observations::class)
            ->set('filter.aspek', (string) DevelopmentAspect::orderBy('sort')->value('id'))
            ->assertOk()
            ->set('filter.anak', (string) $this->studentId)
            ->assertOk()
            ->set('filter.aspek', '')
            ->assertOk();
    }

    public function test_teacher_records_observation_without_photo(): void
    {
        Livewire::actingAs($this->teacher)->test(Observations::class)
            ->call('create', $this->studentId)
            ->set('form.note', 'Berani bercerita di depan teman.')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('observations', ['student_id' => $this->studentId, 'note' => 'Berani bercerita di depan teman.', 'photo' => null]);
    }

    public function test_teacher_records_observation_with_photo(): void
    {
        Livewire::actingAs($this->teacher)->test(Observations::class)
            ->call('create', $this->studentId)
            ->set('photo', UploadedFile::fake()->image('karya.jpg'))
            ->assertSee('karya.jpg')
            ->set('form.note', 'Menggambar keluarga dengan detail.')
            ->call('save')
            ->assertHasNoErrors();

        $observation = Observation::where('note', 'Menggambar keluarga dengan detail.')->sole();
        Storage::disk('public')->assertExists($observation->photo);
    }

    public function test_choosing_unpreviewable_file_shows_validation_error_instead_of_crashing(): void
    {
        // HEIC lolos aturan `image` Laravel 13 tetapi tidak tampil di Chrome/Firefox, jadi ditolak lewat `mimes`.
        foreach ([
            'mimes' => UploadedFile::fake()->create('IMG_0001.heic', 300, 'image/heic'),
            'image' => UploadedFile::fake()->create('karya.pdf', 100, 'application/pdf'),
        ] as $failedRule => $file) {
            Livewire::actingAs($this->teacher)->test(Observations::class)
                ->call('create', $this->studentId)
                ->set('photo', $file)
                ->assertOk()
                ->assertSee($file->getClientOriginalName())
                ->set('form.note', 'Catatan uji.')
                ->call('save')
                ->assertHasErrors(['photo' => $failedRule]);
        }

        $this->assertDatabaseMissing('observations', ['note' => 'Catatan uji.']);
    }

    public function test_teacher_can_delete_own_observation(): void
    {
        $component = Livewire::actingAs($this->teacher)->test(Observations::class)
            ->call('create', $this->studentId)
            ->set('form.note', 'Akan dihapus.')
            ->call('save');

        $observation = Observation::where('note', 'Akan dihapus.')->sole();

        $component->call('delete', $observation->id)->assertOk();

        $this->assertModelMissing($observation);
    }

    public function test_headmaster_can_view_but_not_write(): void
    {
        $headmaster = User::where('email', 'kepsek@sps.test')->sole();

        $this->actingAs($headmaster)->get(route('learning.observations'))->assertOk()->assertDontSee('wire:click="create"', false);

        Livewire::actingAs($headmaster)->test(Observations::class)->call('create')->assertForbidden();
        Livewire::actingAs($headmaster)->test(Observations::class)->call('save')->assertForbidden();

        $observation = Observation::firstOrFail();
        Livewire::actingAs($headmaster)->test(Observations::class)->call('delete', $observation->id)->assertForbidden();
        $this->assertModelExists($observation);
    }
}
