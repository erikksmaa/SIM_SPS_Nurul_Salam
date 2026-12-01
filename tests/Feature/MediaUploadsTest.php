<?php

namespace Tests\Feature;

use App\Livewire\Cms\Gallery;
use App\Livewire\Cms\Posts;
use App\Livewire\Portal\Bills;
use App\Livewire\Profile;
use App\Models\GalleryPhoto;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Post;
use App\Models\User;
use App\Services\MediaService;
use Database\Seeders\CoreSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Unggahan di halaman memakai sistem media; perintah media:optimalkan mengolah unggahan lama. */
class MediaUploadsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->seed([CoreSeeder::class, DemoSeeder::class]);
    }

    private function user(string $role): User
    {
        return User::where('email', "{$role}@sps.test")->sole();
    }

    private function exifPhoto(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, MediaServiceTest::jpegWithExif());
    }

    public function test_gallery_upload_stores_webp_with_thumbnail_and_delete_removes_both(): void
    {
        Livewire::actingAs($this->user('tu'))->test(Gallery::class)
            ->set('photos', [$this->exifPhoto('pentas-seni.jpg')])
            ->call('uploadPhotos')
            ->assertHasNoErrors();

        $photo = GalleryPhoto::where('title', 'pentas-seni')->sole();
        $this->assertStringEndsWith('.webp', $photo->path);
        Storage::disk('public')->assertExists([$photo->path, MediaService::thumbPath($photo->path)]);
        $this->assertStringNotContainsString('SPSTESTCAM', Storage::disk('public')->get($photo->path));
        $this->assertStringEndsWith('-thumb.webp', $photo->thumb_url);

        Livewire::actingAs($this->user('tu'))->test(Gallery::class)->call('delete', $photo->id);

        Storage::disk('public')->assertMissing([$photo->path, MediaService::thumbPath($photo->path)]);
    }

    public function test_replacing_post_cover_and_avatar_removes_the_old_files(): void
    {
        $tu = $this->user('tu');
        $component = Livewire::actingAs($tu)->test(Posts::class)
            ->call('create')
            ->set('form.title', 'Lomba mewarnai antarkelompok')
            ->set('form.body', 'Anak-anak mewarnai bersama.')
            ->set('cover', $this->exifPhoto('sampul-1.jpg'))
            ->call('save')
            ->assertHasNoErrors();

        $post = Post::where('title', 'Lomba mewarnai antarkelompok')->sole();
        $oldCover = $post->cover;
        $this->assertStringEndsWith('.webp', $oldCover);

        $component->call('edit', $post->id)->set('cover', $this->exifPhoto('sampul-2.jpg'))->call('save')->assertHasNoErrors();

        $newCover = $post->fresh()->cover;
        $this->assertNotSame($oldCover, $newCover);
        Storage::disk('public')->assertMissing([$oldCover, MediaService::thumbPath($oldCover)]);
        Storage::disk('public')->assertExists($newCover);

        Livewire::actingAs($tu)->test(Posts::class)->call('delete', $post->id);
        Storage::disk('public')->assertMissing([$newCover, MediaService::thumbPath($newCover)]);

        $teacher = $this->user('guru');
        Livewire::actingAs($teacher)->test(Profile::class)->set('avatar', $this->exifPhoto('saya.jpg'))->call('saveProfile')->assertHasNoErrors();
        $firstAvatar = $teacher->fresh()->avatar;
        Livewire::actingAs($teacher->fresh())->test(Profile::class)->set('avatar', $this->exifPhoto('saya-2.jpg'))->call('saveProfile')->assertHasNoErrors();

        Storage::disk('public')->assertMissing($firstAvatar);
        $thumb = imagecreatefromstring(Storage::disk('public')->get(MediaService::thumbPath($teacher->fresh()->avatar)));
        $this->assertSame(160, max(imagesx($thumb), imagesy($thumb)), 'Thumbnail avatar: sisi terpanjang 160 px.');
    }

    public function test_parent_payment_proof_image_becomes_private_webp_but_pdf_is_kept(): void
    {
        $parent = $this->user('wali');
        $invoice = Invoice::whereIn('student_id', $parent->guardian->students()->pluck('students.id'))->where('status', '!=', 'paid')->firstOrFail();

        foreach (['bukti.jpg' => '.webp', 'bukti.pdf' => '.pdf'] as $name => $extension) {
            $file = $extension === '.pdf' ? UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n") : $this->exifPhoto($name);

            Livewire::actingAs($parent)->test(Bills::class)
                ->call('openPay', $invoice->id)
                ->set('form.amount', 1000)
                ->set('proof', $file)
                ->call('submit')
                ->assertHasNoErrors();

            $payment = Payment::where('invoice_id', $invoice->id)->latest('id')->firstOrFail();
            $this->assertStringStartsWith('payment-proofs/', $payment->proof_path);
            $this->assertStringEndsWith($extension, $payment->proof_path);
            Storage::disk('local')->assertExists($payment->proof_path);
            Storage::disk('public')->assertMissing($payment->proof_path);

            $this->actingAs($parent)->get(route('files.show', ['type' => 'payment', 'id' => $payment->id]))->assertOk();
        }
    }

    public function test_optimize_command_converts_old_uploads_and_supports_dry_run(): void
    {
        Storage::disk('public')->put('posts/sampul-lama.jpg', MediaServiceTest::jpegWithExif());
        $post = Post::firstOrFail();
        $post->update(['cover' => 'posts/sampul-lama.jpg']);
        Storage::disk('local')->put('payment-proofs/bukti-lama.jpg', MediaServiceTest::jpegWithExif());
        Storage::disk('local')->put('payment-proofs/bukti-lama.pdf', "%PDF-1.4\n");
        $payments = Payment::take(2)->get();
        $payments[0]->update(['proof_path' => 'payment-proofs/bukti-lama.jpg']);
        $payments[1]->update(['proof_path' => 'payment-proofs/bukti-lama.pdf']);

        $this->artisan('media:optimalkan', ['--uji' => true])
            ->expectsOutputToContain('posts/sampul-lama.jpg')
            ->expectsOutputToContain('mode uji')
            ->assertSuccessful();
        $this->assertSame('posts/sampul-lama.jpg', $post->fresh()->cover, 'Mode uji tidak mengubah apa pun.');

        $this->artisan('media:optimalkan')->assertSuccessful();
        $this->assertSame('posts/sampul-lama.webp', $post->fresh()->cover);
        Storage::disk('public')->assertMissing('posts/sampul-lama.jpg');
        Storage::disk('public')->assertExists(['posts/sampul-lama.webp', 'posts/sampul-lama-thumb.webp']);
        $this->assertSame('payment-proofs/bukti-lama.jpg', $payments[0]->fresh()->proof_path, 'Disk privat hanya diolah dengan --privat.');

        $this->artisan('media:optimalkan', ['--privat' => true])->assertSuccessful();
        $this->assertSame('payment-proofs/bukti-lama.webp', $payments[0]->fresh()->proof_path);
        $this->assertSame('payment-proofs/bukti-lama.pdf', $payments[1]->fresh()->proof_path, 'PDF tidak diubah.');
        $this->assertStringNotContainsString('SPSTESTCAM', Storage::disk('local')->get('payment-proofs/bukti-lama.webp'));
    }
}
