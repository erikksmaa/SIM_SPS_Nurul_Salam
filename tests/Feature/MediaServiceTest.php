<?php

namespace Tests\Feature;

use App\Services\MediaService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Pengolah media: WebP, thumbnail, orientasi kamera, metadata EXIF/GPS terbuang. */
class MediaServiceTest extends TestCase
{
    private MediaService $media;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->media = app(MediaService::class);
    }

    /**
     * JPEG lanskap 400×200 (kiri merah, kanan biru) berisi EXIF: Orientation 6 (harus diputar 90° searah jarum jam),
     * merek kamera "SPSTESTCAM", dan blok GPS.
     */
    public static function jpegWithExif(int $orientation = 6): string
    {
        $image = imagecreatetruecolor(400, 200);
        imagefilledrectangle($image, 0, 0, 199, 199, imagecolorallocate($image, 220, 30, 30));
        imagefilledrectangle($image, 200, 0, 399, 199, imagecolorallocate($image, 30, 60, 220));
        ob_start();
        imagejpeg($image, null, 90);
        $jpeg = (string) ob_get_clean();

        // TIFF big-endian: IFD0 (Make, Orientation, GPS pointer) di offset 8, teks Make di 50, IFD GPS di 62
        $entry = fn (int $tag, int $type, int $count, string $value) => pack('nnN', $tag, $type, $count).str_pad($value, 4, "\0");
        $tiff = "MM\0\x2A".pack('N', 8)
            .pack('n', 3)
            .$entry(0x010F, 2, 11, pack('N', 50))
            .$entry(0x0112, 3, 1, pack('n', $orientation))
            .$entry(0x8825, 4, 1, pack('N', 62))
            .pack('N', 0)
            ."SPSTESTCAM\0\0"
            .pack('n', 1).$entry(0x0001, 2, 2, "S\0").pack('N', 0);
        $app1 = "Exif\0\0".$tiff;

        return substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($app1) + 2).$app1.substr($jpeg, 2);
    }

    private function upload(string $contents, string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'media');
        file_put_contents($path, $contents);

        return new UploadedFile($path, $name, null, null, true);
    }

    public function test_jpeg_is_rotated_converted_to_webp_and_stripped_of_exif(): void
    {
        $source = self::jpegWithExif();
        $this->assertStringContainsString('SPSTESTCAM', $source, 'Fixture harus berisi EXIF.');
        $this->assertSame(6, exif_read_data('data://image/jpeg;base64,'.base64_encode($source))['Orientation']);

        $path = $this->media->store($this->upload($source, 'foto-kelas.jpg'), 'gallery');

        $this->assertStringEndsWith('.webp', $path);
        $output = Storage::disk('public')->get($path);
        $this->assertStringStartsWith('RIFF', $output);
        $this->assertStringNotContainsString('Exif', $output);
        $this->assertStringNotContainsString('SPSTESTCAM', $output);

        $image = imagecreatefromstring($output);
        $this->assertSame([200, 400], [imagesx($image), imagesy($image)], 'Gambar diputar menjadi tegak.');
        // Diputar searah jarum jam: sisi kiri (merah) kini di atas
        $top = imagecolorsforindex($image, imagecolorat($image, 100, 20));
        $this->assertGreaterThan(150, $top['red']);
        $this->assertLessThan(100, $top['blue']);

        $this->assertTrue(Storage::disk('public')->exists(MediaService::thumbPath($path)));
    }

    public function test_large_images_are_downscaled_and_get_a_thumbnail(): void
    {
        $path = $this->media->store(UploadedFile::fake()->image('besar.jpg', 3000, 2000), 'gallery');

        $main = imagecreatefromstring(Storage::disk('public')->get($path));
        $thumb = imagecreatefromstring(Storage::disk('public')->get(MediaService::thumbPath($path)));

        $this->assertSame([1920, 1280], [imagesx($main), imagesy($main)]);
        $this->assertSame([480, 320], [imagesx($thumb), imagesy($thumb)]);
    }

    public function test_presets_control_size_and_logo_has_no_thumbnail_and_keeps_transparency(): void
    {
        $profile = $this->media->store(UploadedFile::fake()->image('avatar.png', 1200, 1200), 'avatars', 'public', 'profile');
        $this->assertSame(800, imagesx(imagecreatefromstring(Storage::disk('public')->get($profile))));
        $this->assertSame(160, imagesx(imagecreatefromstring(Storage::disk('public')->get(MediaService::thumbPath($profile)))));

        $png = imagecreatetruecolor(600, 300);
        imagesavealpha($png, true);
        imagefill($png, 0, 0, imagecolorallocatealpha($png, 0, 0, 0, 127));
        ob_start();
        imagepng($png);
        $logo = $this->media->store($this->upload((string) ob_get_clean(), 'logo.png'), 'branding', 'public', 'logo');

        $stored = imagecreatefromstring(Storage::disk('public')->get($logo));
        $this->assertSame(512, imagesx($stored));
        $this->assertSame(127, imagecolorsforindex($stored, imagecolorat($stored, 10, 10))['alpha'], 'Latar transparan tetap transparan.');
        $this->assertFalse(Storage::disk('public')->exists(MediaService::thumbPath($logo)));
    }

    public function test_pdf_and_gif_are_stored_as_is(): void
    {
        $pdf = UploadedFile::fake()->createWithContent('bukti.pdf', "%PDF-1.4\n%uji\n");
        $pdfPath = $this->media->store($pdf, 'payment-proofs', 'local', 'document');
        $this->assertStringEndsWith('.pdf', $pdfPath);
        $this->assertSame("%PDF-1.4\n%uji\n", Storage::disk('local')->get($pdfPath));

        $gifPath = $this->media->store(UploadedFile::fake()->image('animasi.gif', 600, 400), 'gallery');
        $this->assertStringEndsWith('.gif', $gifPath);
        $this->assertTrue(Storage::disk('public')->exists(MediaService::thumbPath($gifPath)), 'GIF tetap dapat thumbnail dari bingkai pertama.');
    }

    public function test_private_documents_become_webp_on_the_local_disk(): void
    {
        $path = $this->media->store($this->upload(self::jpegWithExif(1), 'akta.jpg'), 'ppdb/1', 'local', 'document');

        $this->assertStringStartsWith('ppdb/1/', $path);
        $this->assertStringEndsWith('.webp', $path);
        $this->assertStringNotContainsString('SPSTESTCAM', Storage::disk('local')->get($path));
        Storage::disk('public')->assertMissing($path);
    }

    public function test_unreadable_image_is_rejected_with_a_form_error(): void
    {
        $broken = substr(self::jpegWithExif(1), 0, 400);

        try {
            $this->media->store($this->upload($broken, 'rusak.jpg'), 'gallery', field: 'photo');
            $this->fail('Gambar rusak seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('photo', $e->errors());
        }

        $this->assertSame([], Storage::disk('public')->allFiles('gallery'), 'Berkas mentah tidak boleh tersimpan.');
    }

    public function test_validation_rule_rejects_images_over_the_pixel_limit(): void
    {
        // Header PNG 8000×8000 (64 MP); isi tidak perlu valid karena aturan hanya membaca ukuran
        $png = "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.pack('NN', 8000, 8000)."\x08\x06\0\0\0".pack('N', 0);
        $file = $this->upload($png, 'raksasa.png');

        $validator = Validator::make(['photo' => $file], ['photo' => [MediaService::rule()]]);

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString('megapiksel', $validator->errors()->first('photo'));
        $this->assertTrue(Validator::make(['photo' => UploadedFile::fake()->image('ok.jpg', 800, 600)], ['photo' => [MediaService::rule()]])->passes());
    }

    public function test_delete_removes_file_and_thumbnail_and_optimize_converts_old_uploads(): void
    {
        $path = $this->media->store(UploadedFile::fake()->image('a.jpg', 900, 600), 'gallery');
        $this->media->delete($path);
        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertMissing(MediaService::thumbPath($path));

        Storage::disk('public')->put('posts/lama.jpg', self::jpegWithExif());
        $new = $this->media->optimize('posts/lama.jpg');

        $this->assertSame('posts/lama.webp', $new);
        Storage::disk('public')->assertMissing('posts/lama.jpg');
        $this->assertStringNotContainsString('SPSTESTCAM', Storage::disk('public')->get($new));
        $this->assertNull($this->media->optimize('posts/lama.webp'), 'WebP tidak diolah ulang.');
    }
}
