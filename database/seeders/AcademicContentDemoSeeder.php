<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\LearningMaterial;
use App\Models\PublicDocument;
use App\Models\SchoolProgram;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Contoh konten menu Akademik website (teks buatan sendiri): katalog kegiatan, materi per kelas,
 * kategori agenda pada agenda demo, dan dokumen sekolah berupa PDF kecil.
 */
class AcademicContentDemoSeeder extends Seeder
{
    public function run(): void
    {
        $programs = [
            'harian' => [
                ['Penyambutan & doa pagi', 'Guru menyambut anak di gerbang, lalu doa bersama dan menyanyikan lagu pagi.'],
                ['Circle time', 'Duduk melingkar untuk bercerita, membahas tema hari ini, dan berlatih mendengarkan teman.'],
                ['Main sentra', 'Bergiliran bermain di sentra balok, seni, bahan alam, peran, dan persiapan.'],
                ['Makan bekal bersama', 'Cuci tangan, berdoa, dan makan bekal sambil belajar adab makan.'],
            ],
            'mingguan' => [
                ['Senam ceria', 'Setiap Sabtu pagi anak senam bersama dengan lagu anak dan gerak motorik.'],
                ['Hari Bekal Sehat', 'Setiap Jumat anak membawa bekal buah atau sayur.'],
                ['Murajaah surat pendek', 'Mengulang hafalan surat pendek dan doa harian dengan bernyanyi.'],
            ],
            'bulanan' => [
                ['Kunjungan perpustakaan keliling', 'Anak memilih dan membaca buku cerita dari mobil perpustakaan.'],
                ['Pemeriksaan tumbuh kembang', 'Penimbangan dan pengukuran tinggi badan bersama kader posyandu.'],
            ],
            'tahunan' => [
                ['Outing class', 'Belajar di luar sekolah, misalnya ke kebun, pasar tradisional, atau museum.'],
                ['Peringatan hari besar Islam', 'Manasik haji cilik, pawai muharam, dan kegiatan Ramadan.'],
                ['Pentas akhir tahun', 'Anak menampilkan lagu, tari, dan hafalan di depan Ayah Bunda.'],
            ],
        ];
        foreach ($programs as $frequency => $items) {
            foreach ($items as $index => [$title, $description]) {
                SchoolProgram::updateOrCreate(['title' => $title], ['frequency' => $frequency, 'description' => $description, 'sort' => $index + 1, 'is_published' => true]);
            }
        }

        $year = AcademicYear::current();
        $groups = ClassGroup::where('is_active', true)->orderBy('age_min')->get();
        foreach ($groups as $group) {
            $slug = Str::slug($group->name);
            $materials = [
                ['atp', 'Alur Tujuan Pembelajaran '.$group->name, 'Gambaran capaian dan alur tujuan pembelajaran satu tahun.', 'publik', true],
                ['modul', 'Modul ajar tema Diriku', 'Kegiatan main dan pijakan untuk tema Diriku.', 'publik', true],
                ['video', 'Lagu gerak "Anggota Tubuhku"', 'Video lagu gerak yang dipakai di kelas.', 'publik', false],
                ['rpp', 'RPPH minggu pertama', 'Rencana harian untuk guru (internal).', 'internal', true],
                ['media', 'Kartu gambar kegiatan di rumah', 'Media bermain untuk Ayah Bunda di rumah.', 'wali', true],
            ];
            foreach ($materials as $index => [$type, $title, $description, $visibility, $hasFile]) {
                $path = null;
                if ($hasFile) {
                    $path = "learning-materials/demo-{$slug}-{$type}.pdf";
                    Storage::disk('local')->put($path, $this->pdf($title));
                }
                LearningMaterial::updateOrCreate(['class_group_id' => $group->id, 'title' => $title], [
                    'academic_year_id' => $year?->id, 'semester' => 1, 'type' => $type, 'description' => $description, 'visibility' => $visibility, 'sort' => $index + 1,
                    'file_path' => $path, 'file_name' => $path ? Str::slug($title).'.pdf' : null,
                    'video_url' => $type === 'video' ? 'https://www.youtube.com/watch?v=aBcDeFgHiJk' : null,
                ]);
            }
        }

        // Agenda demo mendapat kategori website; tambah outing class & wisuda
        $categories = EventCategory::pluck('id', 'name');
        $map = ['kegiatan' => 'Kegiatan Sekolah', 'pembagian_laporan' => 'Kalender Pendidikan', 'libur' => 'Libur', 'pertemuan_wali' => 'Parenting'];
        foreach ($map as $type => $name) {
            Event::where('type', $type)->whereNull('event_category_id')->update(['event_category_id' => $categories[$name] ?? null]);
        }
        Event::where('title', 'like', 'Outing Class%')->update(['event_category_id' => $categories['Outing Class'] ?? null]);
        Event::firstOrCreate(['title' => 'Wisuda Kelompok B'], [
            'type' => 'kegiatan', 'event_category_id' => $categories['Wisuda'] ?? null, 'start_at' => today()->addMonths(6)->setTime(8, 0),
            'end_at' => today()->addMonths(6)->setTime(11, 0), 'location' => 'Aula desa', 'is_public' => true, 'description' => 'Pelepasan anak Kelompok B bersama Ayah Bunda.',
        ]);

        $documents = [
            ['KOSP', 'Kurikulum Operasional Satuan Pendidikan', 12],
            ['Kalender Pendidikan', 'Kalender Pendidikan Tahun Ajaran Ini', 30],
            ['Program Semester', 'Program Semester Ganjil', 9],
            ['SOP & Tata Tertib', 'Tata Tertib Anak dan Orang Tua', 21],
            ['Form Administrasi', 'Formulir Izin Tidak Masuk', 44],
        ];
        foreach ($documents as $index => [$category, $title, $downloads]) {
            $path = 'public-documents/demo-'.Str::slug($title).'.pdf';
            Storage::disk('local')->put($path, $content = $this->pdf($title));
            PublicDocument::updateOrCreate(['title' => $title], [
                'category' => $category, 'file_path' => $path, 'file_name' => Str::slug($title).'.pdf', 'mime' => 'application/pdf',
                'size' => strlen($content), 'download_count' => $downloads, 'sort' => $index + 1, 'is_published' => true,
            ]);
        }
    }

    /** PDF satu halaman yang valid berisi satu baris judul (pengganti berkas asli pada data demo). */
    private function pdf(string $title): string
    {
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], 'Contoh dokumen: '.$title);
        $stream = "BT /F1 18 Tf 60 760 Td ({$text}) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }
}
