<?php

namespace Database\Seeders;

use App\Models\ClassGroup;
use App\Models\FeedbackTicket;
use App\Models\GalleryPhoto;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Contoh konten beranda & layanan kontak (teks buatan sendiri): slide hero, angka alumni, deskripsi kelas,
 * petunjuk arah ke sekolah, album galeri ilustrasi, dan dua tiket saran & pengaduan.
 */
class HomeContentDemoSeeder extends Seeder
{
    public function run(): void
    {
        Setting::put([
            'hero_slides' => "Belajar lewat bermain, setiap hari|Sentra balok, seni, bahan alam, dan peran membuat anak aktif bereksplorasi.\nAyah Bunda ikut memantau|Kehadiran, kegiatan, dan perkembangan anak bisa dilihat dari portal orang tua.",
            'alumni_count' => '320',
            'directions' => "Dari Alun-alun Kedungwuni, ambil arah ke Jalan Raya Sidodadi.\nSetelah masjid besar di kanan jalan, belok kiri ke gang pertama.\nSekolah berada di sebelah kanan, pagar berwarna coklat dengan papan nama SPS Nurul Salam.",
        ]);

        $descriptions = [
            'Kelas pengenalan sekolah untuk anak usia 3–4 tahun. Fokus pada adaptasi, bermain bersama, dan kemandirian sederhana.',
            'Anak mulai mengenal simbol, angka, dan huruf melalui main sentra serta proyek kecil bersama teman.',
            'Persiapan masuk SD: literasi dan numerasi awal, kemandirian, serta keterampilan sosial.',
        ];
        foreach (ClassGroup::where('is_active', true)->orderBy('age_min')->get() as $index => $group) {
            if (blank($group->public_description) && isset($descriptions[$index])) {
                $group->update(['public_description' => $descriptions[$index]]);
            }
        }

        $this->seedGalleryAlbums();

        if (! FeedbackTicket::where('code', 'SP-CONTOH1')->exists()) {
            FeedbackTicket::create([
                'code' => 'SP-CONTOH1', 'category' => 'saran', 'name' => 'Bunda Kirana', 'phone' => '081234567890', 'phone_last4' => '7890',
                'message' => 'Mohon area penjemputan diberi kanopi supaya anak tidak kepanasan saat menunggu dijemput.',
                'status' => 'diproses', 'response' => 'Terima kasih sarannya, Bunda. Pemasangan kanopi sedang kami ajukan dalam anggaran semester ini.',
                'responded_at' => now()->subDay(),
            ]);
            FeedbackTicket::create([
                'code' => 'SP-CONTOH2', 'category' => 'apresiasi', 'is_anonymous' => true, 'phone_last4' => '4321',
                'message' => 'Terima kasih untuk kegiatan outing class kemarin, anak saya bercerita terus sampai rumah.',
                'status' => 'baru',
            ]);
        }
    }

    /**
     * Album galeri contoh untuk seksi "Cerita dari kelas". Gambarnya ilustrasi sederhana yang digambar dengan GD
     * (langit, matahari, bukit) — bukan foto anak sungguhan. Dilewati bila galeri sudah berisi.
     */
    private function seedGalleryAlbums(): void
    {
        if (GalleryPhoto::exists() || ! function_exists('imagewebp')) {
            return;
        }

        $albums = [
            ['Market Day', [253, 240, 207], [245, 181, 46]],
            ['Outing ke Kebun', [220, 236, 248], [143, 181, 115]],
            ['Pentas Akhir Semester', [251, 225, 232], [226, 87, 127]],
            ['Senam Pagi', [234, 216, 200], [62, 142, 208]],
        ];
        foreach ($albums as $index => [$album, $sky, $accent]) {
            foreach ([1, 2] as $photo) {
                $path = 'gallery/demo-'.Str::slug($album)."-{$photo}.webp";
                Storage::disk('public')->put($path, $this->illustration($sky, $accent, $photo));
                GalleryPhoto::create([
                    'album' => $album, 'title' => "{$album} {$photo}", 'path' => $path, 'caption' => 'Ilustrasi contoh',
                    'taken_at' => today()->subMonths($index)->subDays($photo), 'is_published' => true,
                ]);
            }
        }
    }

    /**
     * @param  array{int, int, int}  $sky
     * @param  array{int, int, int}  $accent
     */
    private function illustration(array $sky, array $accent, int $variant): string
    {
        $image = imagecreatetruecolor(960, 720);
        imagefill($image, 0, 0, imagecolorallocate($image, ...$sky));
        imagefilledellipse($image, $variant === 1 ? 760 : 200, 150, 150, 150, imagecolorallocate($image, 245, 181, 46));
        imagefilledellipse($image, 300, 760, 1100, 420, imagecolorallocate($image, ...$accent));
        imagefilledellipse($image, 820, 800, 900, 380, imagecolorallocate($image, 110, 70, 40));
        foreach ([[380, 430], [480, 410], [580, 440]] as [$x, $y]) {
            imagefilledellipse($image, $x, $y, 70, 70, imagecolorallocate($image, 255, 253, 246));
            imagefilledrectangle($image, $x - 28, $y + 40, $x + 28, $y + 150, imagecolorallocate($image, ...$accent));
        }

        ob_start();
        imagewebp($image, null, 80);
        imagedestroy($image);

        return (string) ob_get_clean();
    }
}
