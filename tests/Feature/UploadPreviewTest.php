<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings;
use App\Livewire\Cms\Gallery;
use App\Livewire\Cms\Posts;
use App\Livewire\Learning\Activities;
use App\Livewire\Portal\Bills;
use App\Livewire\Profile;
use App\Livewire\Students\Form as StudentForm;
use App\Models\Invoice;
use App\Models\User;
use Database\Seeders\CoreSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Memilih berkas yang tidak bisa dipratinjau (HEIC dari iPhone, PDF) tidak boleh membuat form error;
 * nama berkas tampil dan validasi menolak HEIC untuk foto yang akan ditampilkan di browser.
 */
class UploadPreviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed([CoreSeeder::class, DemoSeeder::class]);
    }

    private function heic(): UploadedFile
    {
        return UploadedFile::fake()->create('IMG_0001.heic', 300, 'image/heic');
    }

    private function user(string $role): User
    {
        return User::where('email', "{$role}@sps.test")->sole();
    }

    public function test_profile_avatar_rejects_heic_without_crashing(): void
    {
        Livewire::actingAs($this->user('guru'))->test(Profile::class)
            ->set('avatar', $this->heic())
            ->assertOk()
            ->call('saveProfile')
            ->assertHasErrors(['avatar' => 'mimes']);
    }

    public function test_student_photo_rejects_heic_without_crashing(): void
    {
        Livewire::actingAs($this->user('tu'))->test(StudentForm::class)
            ->set('photo', $this->heic())
            ->assertOk()
            ->call('save')
            ->assertHasErrors(['photo' => 'mimes']);
    }

    public function test_post_cover_rejects_heic_without_crashing(): void
    {
        Livewire::actingAs($this->user('tu'))->test(Posts::class)
            ->call('create')
            ->set('cover', $this->heic())
            ->assertOk()
            ->assertSee('IMG_0001.heic')
            ->call('save')
            ->assertHasErrors(['cover' => 'mimes']);
    }

    public function test_activity_photo_rejects_heic_without_crashing(): void
    {
        Livewire::actingAs($this->user('guru'))->test(Activities::class)
            ->call('create')
            ->set('photo', $this->heic())
            ->assertOk()
            ->call('save')
            ->assertHasErrors(['photo' => 'mimes']);
    }

    public function test_school_logo_rejects_heic_without_crashing(): void
    {
        Livewire::actingAs($this->user('admin'))->test(Settings::class)
            ->set('logo', $this->heic())
            ->assertOk()
            ->call('save')
            ->assertHasErrors(['logo' => 'mimes']);
    }

    public function test_gallery_bulk_upload_rejects_heic_but_accepts_jpeg(): void
    {
        Livewire::actingAs($this->user('tu'))->test(Gallery::class)
            ->set('photos', [UploadedFile::fake()->image('main-pasir.jpg'), $this->heic()])
            ->call('uploadPhotos')
            ->assertHasErrors(['photos.1' => 'mimes']);

        $this->assertDatabaseMissing('gallery_photos', ['title' => 'main-pasir']);

        Livewire::actingAs($this->user('tu'))->test(Gallery::class)
            ->set('photos', [UploadedFile::fake()->image('main-pasir.jpg')])
            ->call('uploadPhotos')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('gallery_photos', ['title' => 'main-pasir']);
    }

    public function test_parent_payment_proof_pdf_shows_file_name_instead_of_preview(): void
    {
        $parent = $this->user('wali');
        $invoice = Invoice::whereIn('student_id', $parent->guardian->students()->pluck('students.id'))->where('status', '!=', 'paid')->first();
        $this->assertNotNull($invoice, 'Data demo harus punya tagihan wali yang belum lunas.');

        Livewire::actingAs($parent)->test(Bills::class)
            ->call('openPay', $invoice->id)
            ->set('proof', UploadedFile::fake()->create('bukti-transfer.pdf', 120, 'application/pdf'))
            ->assertOk()
            ->assertSee('bukti-transfer.pdf');
    }
}
