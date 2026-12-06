<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\DevelopmentAspect;
use App\Models\Employee;
use App\Models\Facility;
use App\Models\Faq;
use App\Models\FeeType;
use App\Models\PpdbPeriod;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data inti yang dibutuhkan sistem agar bisa berjalan.
 * Aman dijalankan di server produksi (tidak memakai Faker).
 */
class CoreSeeder extends Seeder
{
    public function run(): void
    {
        $this->settings();
        $year = $this->academicYears();
        $this->feeTypes();
        $this->aspects();
        $staff = $this->staff();
        $this->groups($year, $staff);
        $this->ppdb();
        $this->publicContent();
    }

    private function settings(): void
    {
        Setting::put([
            'school_name' => 'SPS Nurul Salam',
            'school_full_name' => 'SPS Nurul Salam Sidodadi',
            'npsn' => '69878787',
            'level' => 'PAUD / Satuan PAUD Sejenis (SPS)',
            'status' => 'Nonformal / Swasta',
            'address' => 'Sidodadi, Kel. Kedungwuni Timur, Kec. Kedungwuni, Kab. Pekalongan, Jawa Tengah',
            'phone' => '0285-000000',
            'whatsapp' => '6281200000000',
            'email' => 'info@spsnurulsalam.sch.id',
            'instagram' => 'https://instagram.com/',
            'facebook' => 'https://facebook.com/',
            'youtube' => 'https://youtube.com/',
            'maps_embed' => 'https://www.google.com/maps?q=Kedungwuni+Timur+Pekalongan&output=embed',
            'opening_hours' => 'Senin – Sabtu, 07.30 – 11.00 WIB',
            'founded_year' => '2015',
            'headmaster_name' => 'Siti Aminah, S.Pd.AUD',
            'headmaster_nip' => '-',
            'hero_title' => 'Tumbuh Ceria, Berakhlak Mulia',
            'hero_subtitle' => 'Satuan PAUD yang menumbuhkan anak usia dini melalui bermain, eksplorasi, dan pembiasaan nilai-nilai Islami dalam suasana hangat dan aman.',
            'vision' => 'Terwujudnya generasi usia dini yang sehat, cerdas, ceria, mandiri, dan berakhlakul karimah.',
            'mission' => "Menyelenggarakan pembelajaran melalui bermain yang menyenangkan dan bermakna.\nMenanamkan nilai agama dan moral sejak dini melalui pembiasaan.\nMengembangkan seluruh aspek perkembangan anak secara seimbang.\nMembangun kemitraan yang erat antara sekolah dan keluarga.\nMenyediakan lingkungan belajar yang aman, sehat, dan ramah anak.",
            'history' => 'SPS Nurul Salam berdiri atas prakarsa tokoh masyarakat dan orang tua di Dusun Sidodadi yang menginginkan layanan pendidikan anak usia dini yang terjangkau, dekat dengan rumah, dan berlandaskan nilai-nilai keislaman. Berawal dari kelompok bermain kecil di serambi musala, kini SPS Nurul Salam terus berkembang dan dipercaya masyarakat sebagai tempat pertama anak-anak belajar mengenal dunia.',
            'headmaster_message' => 'Setiap anak adalah pribadi yang unik dengan potensinya sendiri. Di SPS Nurul Salam, kami berkomitmen menemani tumbuh kembang Ananda dengan penuh kasih sayang, kesabaran, dan keteladanan — bersama Ayah dan Bunda sebagai mitra utama.',
            'programs' => 'Belajar lewat sentra|Anak bergiliran bermain di sentra balok, seni, bahan alam, peran, dan persiapan.|blocks
Pembiasaan Islami|Doa harian, hafalan surat pendek, praktik wudu & salat, serta kisah teladan.|moon-star
Bercerita & bernyanyi|Circle time setiap pagi untuk melatih bahasa, mendengarkan, dan percaya diri.|music
Bekal sehat bersama|Makan bekal bersama sambil belajar adab makan dan gizi seimbang.|utensils
Parenting rutin|Pertemuan berkala bersama Ayah Bunda tentang tumbuh kembang anak.|users-round
Laporan digital|Kehadiran, kegiatan harian, dan laporan perkembangan bisa dilihat di portal orang tua.|chart-column',
            'bank_name' => 'Bank Jateng',
            'bank_account' => '0000000000',
            'bank_holder' => 'SPS Nurul Salam',
            'spp_due_day' => '10',
            'nis_prefix' => now()->format('Y'),
            'invoice_prefix' => 'INV',
            'receipt_prefix' => 'KW',
            'letter_code' => 'SPS-NS',
            'backup_keep' => '14',
        ]);
    }

    private function academicYears(): AcademicYear
    {
        $y = now()->month >= 7 ? now()->year : now()->year - 1;

        AcademicYear::updateOrCreate(['name' => "$y/".($y + 1), 'semester' => 2], [
            'start_date' => ($y + 1).'-01-01', 'end_date' => ($y + 1).'-06-30', 'is_active' => false,
        ]);

        return AcademicYear::updateOrCreate(['name' => "$y/".($y + 1), 'semester' => 1], [
            'start_date' => "$y-07-01", 'end_date' => "$y-12-31", 'is_active' => true,
        ]);
    }

    private function feeTypes(): void
    {
        $types = [
            ['PENDAFTARAN', 'Biaya Pendaftaran', 100000, false],
            ['DAFTAR_ULANG', 'Daftar Ulang', 500000, false],
            ['SPP', 'SPP Bulanan', 75000, true],
            ['SERAGAM', 'Seragam', 350000, false],
            ['PERLENGKAPAN', 'Perlengkapan Belajar', 150000, false],
            ['KEGIATAN', 'Kegiatan / Outing', 100000, false],
        ];

        foreach ($types as [$code, $name, $amount, $monthly]) {
            FeeType::updateOrCreate(['code' => $code], [
                'name' => $name, 'default_amount' => $amount, 'is_monthly' => $monthly,
            ]);
        }
    }

    private function aspects(): void
    {
        $aspects = [
            ['NAM', 'Nilai Agama dan Moral', 'emerald', [
                'Mengenal dan melafalkan doa sehari-hari',
                'Menirukan gerakan ibadah dengan urutan yang benar',
                'Berperilaku jujur, sopan, dan suka menolong',
            ]],
            ['FM', 'Fisik-Motorik', 'orange', [
                'Melakukan gerakan tubuh terkoordinasi (berlari, melompat, menangkap)',
                'Menggunakan jari untuk menjimpit, meronce, dan menggunting',
                'Menjaga kebersihan diri dan pola hidup sehat',
            ]],
            ['KOG', 'Kognitif', 'sky', [
                'Mengenal konsep bilangan dan membilang benda',
                'Mengelompokkan benda berdasarkan warna, bentuk, dan ukuran',
                'Memecahkan masalah sederhana dalam kegiatan bermain',
            ]],
            ['BHS', 'Bahasa', 'teal', [
                'Memahami dan melaksanakan perintah sederhana',
                'Menceritakan kembali pengalaman atau isi cerita',
                'Mengenal simbol huruf dan bunyi awal kata',
            ]],
            ['SE', 'Sosial Emosional', 'violet', [
                'Mau berbagi dan bergantian dengan teman',
                'Mengenali dan mengungkapkan perasaan dengan tepat',
                'Menunjukkan sikap mandiri dalam kegiatan sehari-hari',
            ]],
            ['SENI', 'Seni dan Kreativitas', 'pink', [
                'Menggambar dan mewarnai sesuai imajinasi',
                'Bernyanyi dan bergerak mengikuti irama',
                'Membuat karya dari bahan alam atau bahan bekas',
            ]],
        ];

        foreach ($aspects as $i => [$code, $name, $color, $indicators]) {
            $aspect = DevelopmentAspect::updateOrCreate(['code' => $code], [
                'name' => $name, 'color' => $color, 'sort' => $i + 1,
            ]);

            foreach ($indicators as $j => $desc) {
                $aspect->indicators()->updateOrCreate(['code' => $code.'.'.($j + 1)], ['description' => $desc]);
            }
        }
    }

    /** @return array<string, User> */
    private function staff(): array
    {
        $people = [
            'admin' => ['Admin Sistem', 'admin@sps.test', 'Administrator Sistem'],
            'kepsek' => ['Siti Aminah, S.Pd.AUD', 'kepsek@sps.test', 'Kepala Sekolah'],
            'guru' => ['Nur Hidayah, S.Pd', 'guru@sps.test', 'Guru Kelas'],
            'guru2' => ['Ani Rahmawati', 'guru2@sps.test', 'Guru Pendamping'],
            'guru3' => ['Lailatul Fitriyah, S.Pd', 'guru3@sps.test', 'Guru Kelas'],
            'tu' => ['Fajar Setiawan', 'tu@sps.test', 'Staf Tata Usaha'],
            'bendahara' => ['Umi Kulsum', 'bendahara@sps.test', 'Bendahara'],
        ];

        $users = [];
        foreach ($people as $key => [$name, $email, $position]) {
            $role = preg_replace('/\d+$/', '', $key);
            $users[$key] = User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'is_active' => true,
            ]);
            $users[$key]->syncRoles([$role]);

            Employee::updateOrCreate(['user_id' => $users[$key]->id], [
                'position' => $position,
                'employment_status' => $role === 'admin' ? 'Kontrak' : 'Honorer',
                'gender' => in_array($key, ['admin', 'tu']) ? 'L' : 'P',
                'education' => str_contains($name, 'S.Pd') ? 'S1 PG-PAUD' : 'SMA/Sederajat',
                'joined_at' => now()->subYears(rand(1, 8))->startOfYear(),
            ]);
        }

        return $users;
    }

    private function groups(AcademicYear $year, array $staff): void
    {
        $groups = [
            ['Kelompok Bermain', 'KB', 3, 4, 12, 'Ruang Pelangi', 'amber', 'guru3', null],
            ['Kelompok A', 'TK', 4, 5, 15, 'Ruang Mentari', 'sky', 'guru', 'guru2'],
            ['Kelompok B', 'TK', 5, 6, 15, 'Ruang Bintang', 'emerald', 'guru3', 'guru2'],
        ];

        foreach ($groups as [$name, $program, $min, $max, $cap, $room, $color, $main, $assistant]) {
            ClassGroup::updateOrCreate(['name' => $name], [
                'program' => $program, 'age_min' => $min, 'age_max' => $max, 'capacity' => $cap,
                'room' => $room, 'color' => $color, 'academic_year_id' => $year->id,
                'homeroom_teacher_id' => $staff[$main]->id,
                'assistant_teacher_id' => $assistant ? $staff[$assistant]->id : null,
            ]);
        }
    }

    private function ppdb(): void
    {
        $next = (now()->month >= 7 ? now()->year : now()->year - 1) + 1;

        PpdbPeriod::updateOrCreate(['name' => "PPDB $next/".($next + 1).' Gelombang 1'], [
            'academic_year' => "$next/".($next + 1),
            'wave' => 'Gelombang 1',
            'start_date' => now()->startOfMonth(),
            'end_date' => now()->addMonths(3)->endOfMonth(),
            'quota' => 30,
            'registration_fee' => 100000,
            'reenrollment_fee' => 500000,
            'min_age_months' => 36,
            'max_age_months' => 78,
            'requirements' => "Fotokopi Akta Kelahiran anak\nFotokopi Kartu Keluarga\nPas foto anak ukuran 3x4 (2 lembar)\nFotokopi KTP kedua orang tua\nFotokopi KIA / kartu imunisasi (jika ada)",
            'description' => 'Pendaftaran peserta didik baru untuk Kelompok Bermain (3–4 th), Kelompok A (4–5 th), dan Kelompok B (5–6 th).',
            'is_active' => true,
        ]);
    }

    private function publicContent(): void
    {
        // Sarana & fasilitas (halaman Profil). Detail, foto, dan kelompok diatur di Website › Sarana & fasilitas.
        foreach ([
            'Ruang kelas yang cerah dan ramah anak',
            'Area bermain luar ruang (APE outdoor)',
            'Sudut baca & pojok sentra',
            'Tempat wudu dan musala anak',
            'Toilet anak yang bersih',
            'UKS & kotak P3K',
        ] as $sort => $name) {
            Facility::firstOrCreate(['name' => $name], ['group' => 'fasilitas', 'sort' => $sort + 1]);
        }

        $faqs = [
            ['Berapa usia minimal untuk mendaftar?', 'Anak dapat mendaftar mulai usia 3 tahun untuk Kelompok Bermain. Kelompok A untuk usia 4–5 tahun dan Kelompok B untuk usia 5–6 tahun.'],
            ['Bagaimana cara mendaftar?', 'Pendaftaran dilakukan secara online melalui menu PPDB di website ini. Siapkan scan/foto akta kelahiran, KK, dan pas foto anak. Setelah mendaftar Anda akan mendapat nomor pendaftaran untuk memantau status.'],
            ['Jam berapa kegiatan belajar dimulai?', 'Kegiatan belajar berlangsung Senin–Sabtu pukul 07.30–11.00 WIB, diawali dengan penyambutan, doa pagi, dan kegiatan inti melalui bermain.'],
            ['Apakah orang tua bisa memantau perkembangan anak?', 'Bisa. Setiap wali mendapat akun Portal Orang Tua untuk melihat kehadiran, kegiatan harian, buku penghubung, laporan perkembangan, dan tagihan.'],
            ['Bagaimana cara membayar SPP?', 'Pembayaran dapat dilakukan tunai di sekolah atau transfer ke rekening sekolah, lalu unggah bukti transfer melalui Portal Orang Tua. Kuitansi digital terbit setelah diverifikasi bendahara.'],
        ];
        $faqTopics = ['Pendaftaran', 'Pendaftaran', 'Kegiatan belajar', 'Portal orang tua', 'Biaya & pembayaran'];
        foreach ($faqs as $i => [$q, $a]) {
            Faq::updateOrCreate(['question' => $q], ['answer' => $a, 'sort' => $i, 'topic' => $faqTopics[$i] ?? 'Umum']);
        }

        $testimonials = [
            ['Bunda Rina', 'Wali dari Aisyah, Kelompok B', 'Alhamdulillah, Aisyah jadi lebih mandiri dan rajin berdoa sebelum makan. Gurunya sabar dan komunikatif sekali.'],
            ['Ayah Hendra', 'Wali dari Rafa, Kelompok A', 'Senang bisa memantau kegiatan Rafa setiap hari lewat portal. Laporannya detail dan mudah dipahami.'],
            ['Bunda Laila', 'Wali dari Zahra, Kelompok Bermain', 'Lingkungannya bersih dan aman. Zahra yang awalnya pemalu sekarang berani bercerita di depan teman-temannya.'],
        ];
        foreach ($testimonials as [$name, $relation, $content]) {
            Testimonial::updateOrCreate(['name' => $name], ['relation' => $relation, 'content' => $content]);
        }
    }
}
