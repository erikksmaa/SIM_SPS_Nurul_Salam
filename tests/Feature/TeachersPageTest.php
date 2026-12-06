<?php

namespace Tests\Feature;

use App\Livewire\Cms\StaffProfiles;
use App\Models\ClassGroup;
use App\Models\User;
use App\Services\MediaService;
use Database\Seeders\CoreSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Tahap 4 website publik: halaman Guru & staf dan profil publik pegawai di CMS. */
class TeachersPageTest extends TestCase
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

    public function test_page_shows_headmaster_teachers_and_support_staff(): void
    {
        $homeroom = ClassGroup::whereNotNull('homeroom_teacher_id')->with('homeroomTeacher')->firstOrFail();

        $this->get(route('teachers'))
            ->assertOk()
            ->assertSeeInOrder(['Siti Aminah, S.Pd.AUD', 'Riwayat pendidikan', 'S1 PG-PAUD – Universitas Terbuka (2016)', 'Sertifikasi', 'Diklat Kepala Satuan PAUD (2019)'])
            ->assertSeeInOrder(['Guru', $homeroom->homeroomTeacher->name, 'Wali Kelas '.$homeroom->name])
            ->assertSeeInOrder(['Tenaga kependidikan', 'Fajar Setiawan', 'Staf Tata Usaha'])
            ->assertSee($homeroom->name.' ('.$homeroom->age_range.')');
    }

    public function test_private_staff_data_never_reaches_the_public_page(): void
    {
        $teacher = $this->user('guru');
        $teacher->employee->update([
            'nip' => '1987654321', 'birth_place' => 'Kota Rahasia', 'birth_date' => '1990-04-12', 'address' => 'Jalan Pribadi 7',
            'certificates' => 'Sertifikat internal rahasia', 'trainings' => 'Pelatihan internal', 'employment_status' => 'GTY',
        ]);
        $teacher->update(['phone' => '081299990000']);
        $this->user('guru2')->employee->update(['show_on_website' => false]);

        $this->get(route('teachers'))
            ->assertOk()
            ->assertSee('Nur Hidayah, S.Pd')
            ->assertDontSee('Ani Rahmawati')
            ->assertDontSee('Admin Sistem')
            ->assertDontSee('1987654321')
            ->assertDontSee('Kota Rahasia')
            ->assertDontSee('1990')
            ->assertDontSee('Jalan Pribadi 7')
            ->assertDontSee('Sertifikat internal rahasia')
            ->assertDontSee('Pelatihan internal')
            ->assertDontSee('081299990000')
            ->assertDontSee('guru@sps.test')
            ->assertDontSee('GTY');
    }

    public function test_account_avatar_is_not_used_on_the_website_only_the_public_photo(): void
    {
        Storage::fake('public');
        $teacher = $this->user('guru');
        $teacher->update(['avatar' => 'avatars/pribadi.webp']);

        $this->get(route('teachers'))->assertDontSee('avatars/pribadi.webp');
        $this->get(route('profile.structure'))->assertDontSee('avatars/pribadi.webp');

        Livewire::actingAs($this->user('tu'))->test(StaffProfiles::class)
            ->call('edit', $teacher->employee->id)
            ->set('photo', UploadedFile::fake()->image('foto-guru.jpg', 1200, 1600))
            ->set('form.public_bio', 'Suka mendongeng dengan boneka tangan.')
            ->set('form.public_education', "S1 PG-PAUD (2018)\n\nS2 Pendidikan Anak (2024)")
            ->call('save')
            ->assertHasNoErrors();

        $employee = $teacher->employee->fresh();
        $this->assertStringStartsWith('staff-public/', $employee->public_photo);
        $this->assertStringEndsWith('.webp', $employee->public_photo);
        $this->assertSame(['S1 PG-PAUD (2018)', 'S2 Pendidikan Anak (2024)'], $employee->public_education);
        Storage::disk('public')->assertExists([$employee->public_photo, MediaService::thumbPath($employee->public_photo)]);

        $this->get(route('teachers'))->assertSee($employee->public_photo_url, false)->assertSee('Suka mendongeng dengan boneka tangan.');
        $this->get(route('profile.structure'))->assertSee(MediaService::thumbPath($employee->public_photo), false);

        // Hapus foto publik → kembali ke avatar inisial, berkas ikut terhapus
        $oldPhoto = $employee->public_photo;
        Livewire::actingAs($this->user('tu'))->test(StaffProfiles::class)
            ->call('edit', $employee->id)->set('form.remove_photo', true)->call('save')->assertHasNoErrors();
        $this->assertNull($employee->fresh()->public_photo);
        Storage::disk('public')->assertMissing([$oldPhoto, MediaService::thumbPath($oldPhoto)]);
    }

    public function test_cms_page_follows_the_permission_matrix(): void
    {
        $this->actingAs($this->user('admin'))->get(route('cms.staff'))->assertOk();
        foreach (['tu', 'kepsek'] as $role) {
            // "Admin Sistem" dicek di peran lain karena saat login sebagai admin namanya tampil di topbar
            $this->actingAs($this->user($role))->get(route('cms.staff'))->assertOk()->assertSee('Nur Hidayah, S.Pd')->assertDontSee('Admin Sistem');
        }
        foreach (['guru', 'bendahara', 'wali'] as $role) {
            $this->actingAs($this->user($role))->get(route('cms.staff'))->assertForbidden();
        }

        $this->user('kepsek')->roles->first()->revokePermissionTo('profil_sekolah.kelola');
        Livewire::actingAs($this->user('kepsek')->fresh())->test(StaffProfiles::class)
            ->call('edit', $this->user('guru')->employee->id)->assertForbidden();
    }

    public function test_admin_account_cannot_be_edited_through_the_staff_page(): void
    {
        Livewire::actingAs($this->user('tu'))->test(StaffProfiles::class)
            ->call('edit', $this->user('admin')->employee->id)
            ->assertNotFound();
    }

    public function test_menu_links_to_the_teachers_page(): void
    {
        $this->get(route('home'))->assertSee(route('teachers'), false);
    }
}
