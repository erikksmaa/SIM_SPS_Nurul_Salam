<?php

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\Employee;
use App\Models\Facility;
use App\Models\Partner;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Contoh konten halaman Profil website (teks buatan sendiri untuk SPS Nurul Salam):
 * identitas & legalitas, tujuan, nilai, budaya, motto, fasilitas, prestasi, mitra, dan urutan struktur.
 */
class ProfileContentDemoSeeder extends Seeder
{
    public function run(): void
    {
        $json = fn (array $items) => json_encode($items, JSON_UNESCAPED_UNICODE);

        Setting::put([
            'foundation' => 'Yayasan Pendidikan Islam Nurul Salam Sidodadi',
            'curriculum' => 'Kurikulum Merdeka PAUD',
            'operational_permit' => 'Izin Operasional Dinas Pendidikan Kab. Pekalongan Tahun 2015',
            'accreditation_grade' => 'B',
            'accreditation_predicate' => 'Baik',
            'accreditation_body' => 'BAN PAUD dan PNF',
            'accreditation_year' => '2023',
            'motto' => 'Bermain Riang, Tumbuh Berakhlak',
            'legalities' => $json([
                'Akta Pendirian Yayasan Pendidikan Islam Nurul Salam Tahun 2014',
                'Pengesahan badan hukum yayasan dari Kementerian Hukum Tahun 2014',
                'Izin Operasional Satuan PAUD dari Dinas Pendidikan Kab. Pekalongan Tahun 2015',
                'NPSN '.setting('npsn', '69878787'),
            ]),
            'goals' => $json([
                'Anak terbiasa berdoa, bersalam, dan berperilaku santun dalam keseharian',
                'Anak percaya diri bercerita, bertanya, dan bermain bersama teman',
                'Anak siap melanjutkan ke jenjang sekolah dasar dengan gembira',
                'Orang tua menjadi mitra aktif dalam pengasuhan dan pembelajaran anak',
            ]),
            'values' => $json([
                ['title' => 'Jujur', 'description' => 'Berkata dan berbuat apa adanya sejak kecil'],
                ['title' => 'Gembira', 'description' => 'Belajar dengan hati senang dan rasa ingin tahu'],
                ['title' => 'Rajin', 'description' => 'Terbiasa merapikan dan menuntaskan kegiatan'],
                ['title' => 'Kasih', 'description' => 'Menyayangi teman, guru, dan lingkungan sekitar'],
            ]),
            'cultures' => $json([
                'Senyum dan salam saat datang maupun pulang',
                'Doa bersama sebelum dan sesudah kegiatan',
                'Antre dengan sabar saat cuci tangan dan mengambil mainan',
                'Hari Bekal Sehat setiap Jumat',
                'Merapikan mainan bersama sebelum pulang',
            ]),
        ]);

        $facilities = [
            'Ruang kelas yang cerah dan ramah anak' => ['prasarana', 3, 'Tiga ruang kelas berventilasi baik dengan karpet, rak terbuka, dan pojok sentra.'],
            'Area bermain luar ruang (APE outdoor)' => ['fasilitas', 1, 'Ayunan, perosotan, dan bak pasir untuk melatih motorik kasar anak.'],
            'Sudut baca & pojok sentra' => ['fasilitas', 3, 'Buku cerita bergambar dan alat main sentra di setiap kelas.'],
            'Tempat wudu dan musala anak' => ['prasarana', 1, 'Tempat wudu rendah sesuai tinggi anak untuk latihan ibadah harian.'],
            'Toilet anak yang bersih' => ['prasarana', 2, 'Kloset dan wastafel berukuran anak, dibersihkan setiap hari.'],
            'UKS & kotak P3K' => ['fasilitas', 1, 'Tempat istirahat anak yang kurang sehat dan perlengkapan pertolongan pertama.'],
            'Alat permainan edukatif dalam ruang' => ['sarana', 45, 'Balok, puzzle, alat musik sederhana, dan media sensorik.'],
            'Meja dan kursi anak' => ['sarana', 60, 'Perabot ringan dengan sudut membulat agar aman dipakai anak.'],
        ];
        $sort = 1;
        foreach ($facilities as $name => [$group, $units, $description]) {
            Facility::updateOrCreate(['name' => $name], ['group' => $group, 'units' => $units, 'description' => $description, 'condition' => 'baik', 'sort' => $sort++, 'is_published' => true]);
        }

        $year = (int) date('Y');
        $achievements = [
            ['Juara 2 Lomba Mewarnai Tingkat Kecamatan', $year, 'kecamatan', 'Alya (Kelompok B)', 'Mewarnai bertema lingkungan bersih bersama peserta dari satuan PAUD se-kecamatan.'],
            ['Penampil Terbaik Festival Tari Anak', $year - 1, 'kabupaten', 'Tim Tari Kelompok A', 'Menampilkan tari kreasi daerah pada festival anak usia dini kabupaten.'],
            ['Juara 3 Hafalan Surat Pendek', $year - 1, 'kecamatan', 'Rafi (Kelompok B)', 'Hasil pembiasaan murajaah setiap pagi di kelas.'],
            ['Guru Inspiratif PAUD Kecamatan', $year - 2, 'kecamatan', 'Nur Hidayah, S.Pd', 'Penghargaan atas inovasi pembelajaran sentra berbahan alam.'],
        ];
        foreach ($achievements as [$title, $achievementYear, $level, $achiever, $description]) {
            Achievement::updateOrCreate(['title' => $title], ['year' => $achievementYear, 'level' => $level, 'achiever' => $achiever, 'description' => $description, 'is_published' => true]);
        }

        $partners = [
            ['Puskesmas Kedungwuni', 'Pemeriksaan kesehatan & gigi anak', 'Pemeriksaan kesehatan berkala, penyuluhan gizi, dan imunisasi lanjutan.', '2017 – sekarang'],
            ['Pemerintah Desa Sidodadi', 'Dukungan sarana & kegiatan', 'Dukungan kegiatan hari besar, lahan bermain, dan program PAUD desa.', '2015 – sekarang'],
            ['Posyandu Mawar Sidodadi', 'Pemantauan tumbuh kembang', 'Penimbangan dan pengukuran tinggi badan anak bersama kader posyandu.', '2018 – sekarang'],
            ['Perpustakaan Daerah Kab. Pekalongan', 'Program literasi', 'Kunjungan perpustakaan keliling dan pinjaman buku cerita anak.', '2022 – sekarang'],
        ];
        foreach ($partners as $index => [$name, $kind, $description, $period]) {
            Partner::updateOrCreate(['name' => $name], ['kind' => $kind, 'description' => $description, 'period' => $period, 'sort' => $index + 1, 'is_published' => true]);
        }

        // Urutan di bagan struktur: guru kelas lebih dulu dari guru pendamping, TU sebelum bendahara
        foreach (['guru@sps.test' => 1, 'guru3@sps.test' => 2, 'guru2@sps.test' => 3, 'tu@sps.test' => 1, 'bendahara@sps.test' => 2] as $email => $order) {
            Employee::where('user_id', User::where('email', $email)->value('id'))->update(['org_order' => $order]);
        }

        // Profil publik halaman Guru & staf (contoh; foto publik diunggah lewat Website › Guru & staf)
        $profiles = [
            'kepsek@sps.test' => [
                'Mendampingi anak usia dini di Sidodadi sejak sekolah ini berdiri, dan aktif di gugus PAUD kecamatan sebagai pendamping guru baru.',
                ['S1 PG-PAUD – Universitas Terbuka (2016)', 'D2 PGTK – Pekalongan (2011)'],
                ['Diklat Kepala Satuan PAUD (2019)', 'Pelatihan Kurikulum Merdeka PAUD (2023)', 'Pendidik PAUD Bersertifikat (2020)'],
            ],
            'guru@sps.test' => ['Senang mengajak anak bercerita dan bereksperimen dengan bahan alam.', ['S1 PG-PAUD (2018)'], ['Pelatihan Pembelajaran Sentra (2022)']],
            'guru3@sps.test' => ['Menemani kelompok termuda beradaptasi dengan lagu, gerak, dan permainan.', ['S1 PG-PAUD (2020)'], ['Pelatihan Deteksi Dini Tumbuh Kembang (2023)']],
            'guru2@sps.test' => ['Guru pendamping yang sabar membantu anak belajar mandiri.', [], []],
        ];
        foreach ($profiles as $email => [$bio, $education, $certifications]) {
            Employee::where('user_id', User::where('email', $email)->value('id'))->update([
                'public_bio' => $bio,
                'public_education' => $education ? json_encode($education, JSON_UNESCAPED_UNICODE) : null,
                'public_certifications' => $certifications ? json_encode($certifications, JSON_UNESCAPED_UNICODE) : null,
            ]);
        }
    }
}
