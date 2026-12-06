<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\CashTransaction;
use App\Models\ClassGroup;
use App\Models\DailyActivity;
use App\Models\DailyNote;
use App\Models\DevelopmentAspect;
use App\Models\Event;
use App\Models\FeeType;
use App\Models\GrowthRecord;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Observation;
use App\Models\Post;
use App\Models\PpdbPeriod;
use App\Models\PpdbRegistration;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentGroupHistory;
use App\Models\User;
use App\Services\BillingService;
use App\Support\Numbering;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Data contoh untuk mencoba aplikasi. JANGAN dijalankan di server produksi.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $faker = fake('id_ID');
        $year = AcademicYear::current();
        $groups = ClassGroup::all();
        $aspects = DevelopmentAspect::with('indicators')->get();
        Auth::setUser(User::role('tu')->first()); // agar log audit & created_by terisi

        $boys = ['Muhammad Rafa Alfarizi', 'Ahmad Fathan', 'Arsyad Maulana', 'Daffa Ramadhan', 'Faiz Al Ghifari', 'Hafiz Pratama', 'Ibrahim Yusuf', 'Kenzo Alvaro', 'Rizky Akbar', 'Zidan Habibie', 'Umar Faruq', 'Naufal Hakim', 'Azka Pratama', 'Raihan Saputra'];
        $girls = ['Aisyah Humaira', 'Zahra Khairunnisa', 'Nadhira Putri', 'Alesha Naura', 'Hana Safitri', 'Kayla Azzahra', 'Salsabila Ramadhani', 'Fatimah Az Zahra', 'Syifa Aulia', 'Qonita Rahma', 'Adiba Shakila', 'Inara Maryam', 'Naila Husna', 'Mikayla Ayu'];
        $names = collect($boys)->map(fn ($n) => [$n, 'L'])->merge(collect($girls)->map(fn ($n) => [$n, 'P']))->shuffle();

        // Akun wali demo dengan 2 anak (kakak-adik)
        $demoParent = User::updateOrCreate(['email' => 'wali@sps.test'], [
            'name' => 'Rina Wulandari', 'phone' => '081234567890',
            'password' => Hash::make('password'), 'email_verified_at' => now(), 'is_active' => true,
        ]);
        $demoParent->syncRoles(['wali']);
        $mother = Guardian::create(['user_id' => $demoParent->id, 'name' => 'Rina Wulandari', 'relation' => 'ibu', 'phone' => '081234567890', 'email' => 'wali@sps.test', 'occupation' => 'Guru', 'address' => 'Sidodadi RT 02/RW 01, Kedungwuni Timur']);
        $father = Guardian::create(['name' => 'Hendra Kurniawan', 'relation' => 'ayah', 'phone' => '081298765432', 'occupation' => 'Wiraswasta', 'address' => 'Sidodadi RT 02/RW 01, Kedungwuni Timur']);

        $students = collect();
        foreach ($names as $i => [$name, $gender]) {
            $group = $groups[$i % $groups->count()];
            $age = rand($group->age_min * 12, $group->age_max * 12 - 1);

            $student = Student::create([
                'nis' => Numbering::nis(),
                'name' => $name,
                'nickname' => Str::before($name, ' ') === 'Muhammad' ? explode(' ', $name)[1] : Str::before($name, ' '),
                'gender' => $gender,
                'birth_place' => 'Pekalongan',
                'birth_date' => now()->subMonths($age)->subDays(rand(0, 27)),
                'religion' => 'Islam',
                'child_order' => rand(1, 3),
                'address' => 'Sidodadi RT 0'.rand(1, 6).'/RW 0'.rand(1, 3).', Kedungwuni Timur, Pekalongan',
                'class_group_id' => $group->id,
                'status' => 'aktif',
                'enrolled_at' => $year->start_date,
                'blood_type' => $faker->randomElement(['A', 'B', 'AB', 'O']),
                'allergies' => rand(1, 6) === 1 ? $faker->randomElement(['Susu sapi', 'Kacang', 'Udang', 'Debu']) : null,
                'immunizations' => 'BCG, Polio, DPT, Campak, Hepatitis B',
                'emergency_contact_name' => $faker->name(),
                'emergency_contact_phone' => '08'.rand(1000000000, 9999999999),
                'photo_consent' => true,
            ]);

            if ($i < 2) {
                $student->guardians()->attach([$mother->id => ['is_primary' => true], $father->id => ['is_primary' => false]]);
            } else {
                $ibu = Guardian::create(['name' => $faker->firstNameFemale().' '.$faker->lastName(), 'relation' => 'ibu', 'phone' => '08'.rand(1000000000, 9999999999), 'occupation' => $faker->randomElement(['Ibu Rumah Tangga', 'Pedagang', 'Guru', 'Karyawan Swasta', 'Penjahit']), 'address' => $student->address]);
                $ayah = Guardian::create(['name' => $faker->firstNameMale().' '.$faker->lastName(), 'relation' => 'ayah', 'phone' => '08'.rand(1000000000, 9999999999), 'occupation' => $faker->randomElement(['Wiraswasta', 'Buruh Batik', 'Petani', 'Karyawan Swasta', 'PNS', 'Pedagang']), 'address' => $student->address]);
                $student->guardians()->attach([$ibu->id => ['is_primary' => true], $ayah->id => ['is_primary' => false]]);
            }

            StudentGroupHistory::create(['student_id' => $student->id, 'class_group_id' => $group->id, 'academic_year_id' => $year->id, 'started_at' => $year->start_date]);

            // Pertumbuhan: 3 pengukuran
            $w = $age / 12 * 2 + 8 + rand(0, 20) / 10;
            $h = $age / 12 * 6 + 77 + rand(0, 40) / 10;
            foreach ([4, 2, 0] as $k => $monthsAgo) {
                GrowthRecord::create([
                    'student_id' => $student->id,
                    'measured_at' => now()->subMonths($monthsAgo)->startOfMonth()->addDays(4),
                    'weight' => round($w + $k * 0.4, 1),
                    'height' => round($h + $k * 1.1, 1),
                    'head_circumference' => round(48 + $age / 24 + $k * 0.2, 1),
                    'recorded_by' => $group->homeroom_teacher_id,
                ]);
            }

            $students->push($student);
        }

        // Presensi 10 hari sekolah terakhir
        $date = today();
        $days = 0;
        while ($days < 10) {
            if (! $date->isSunday() && ! $date->isFuture()) {
                foreach ($students as $s) {
                    $r = rand(1, 100);
                    $status = $r <= 88 ? 'H' : ($r <= 94 ? 'S' : ($r <= 98 ? 'I' : 'A'));
                    Attendance::create([
                        'student_id' => $s->id, 'class_group_id' => $s->class_group_id, 'date' => $date->toDateString(),
                        'status' => $status, 'check_in' => $status === 'H' ? '07:'.rand(15, 45) : null,
                        'check_out' => $status === 'H' ? '11:00' : null,
                        'recorded_by' => $groups->firstWhere('id', $s->class_group_id)->homeroom_teacher_id,
                    ]);
                }
                $days++;
            }
            $date = $date->copy()->subDay();
        }

        // Observasi perkembangan
        $notes = [
            'NAM' => ['Ananda sudah hafal doa sebelum makan dan melafalkannya dengan lantang', 'Mengajak teman berdoa sebelum kegiatan', 'Mengucapkan terima kasih setelah dibantu teman'],
            'FM' => ['Mampu meronce manik-manik sebanyak 10 buah dengan rapi', 'Melompat dengan dua kaki sejauh 1 meter', 'Menggunting mengikuti pola garis lurus'],
            'KOG' => ['Membilang benda 1–10 dengan tepat', 'Mengelompokkan balok berdasarkan warna', 'Menyusun puzzle 12 keping secara mandiri'],
            'BHS' => ['Menceritakan pengalaman berlibur dengan runtut', 'Mengenal huruf awal namanya sendiri', 'Menjawab pertanyaan guru tentang isi cerita'],
            'SE' => ['Mau bergantian saat bermain ayunan', 'Membantu merapikan mainan tanpa diminta', 'Mulai berani tampil di depan kelas'],
            'SENI' => ['Menggambar keluarga dengan warna yang beragam', 'Bernyanyi lagu "Aku Anak Sholeh" sambil bergerak', 'Membuat kolase dari daun kering'],
        ];
        foreach ($students as $s) {
            foreach ($aspects as $aspect) {
                foreach (range(1, rand(1, 2)) as $n) {
                    Observation::create([
                        'student_id' => $s->id,
                        'development_aspect_id' => $aspect->id,
                        'development_indicator_id' => $aspect->indicators->random()->id,
                        'academic_year_id' => $year->id,
                        'observed_at' => now()->subDays(rand(1, 60)),
                        'type' => $faker->randomElement(['anekdot', 'checklist', 'hasil_karya']),
                        'level' => $faker->randomElement(['MB', 'BSH', 'BSH', 'BSB']),
                        'note' => $faker->randomElement($notes[$aspect->code]),
                        'recorded_by' => $groups->firstWhere('id', $s->class_group_id)->homeroom_teacher_id,
                    ]);
                }
            }
        }

        // Kegiatan harian & buku penghubung
        $activities = [
            ['Mengenal Ciptaan Allah: Tumbuhan', 'keagamaan', 'Anak-anak berjalan mengelilingi halaman sekolah, mengamati berbagai tanaman, lalu bersama-sama mengucapkan "Subhanallah".'],
            ['Meronce Manik-Manik Warna-Warni', 'motorik', 'Melatih koordinasi mata dan tangan dengan meronce manik-manik sesuai pola warna.'],
            ['Eksperimen Sederhana: Tenggelam & Terapung', 'eksplorasi', 'Anak menebak dan mencoba benda mana yang tenggelam atau terapung di dalam baskom air.'],
            ['Melukis dengan Jari', 'seni', 'Anak berkreasi melukis bebas menggunakan cat air dan jari tangan di atas kertas besar.'],
            ['Bermain Peran: Pasar-Pasaran', 'bermain', 'Anak bermain peran sebagai penjual dan pembeli untuk melatih komunikasi dan berhitung sederhana.'],
            ['Bercerita: Kisah Nabi Nuh', 'bahasa', 'Guru membacakan kisah, anak menjawab pertanyaan dan menceritakan kembali bagian favoritnya.'],
        ];
        foreach ($groups as $g) {
            foreach ($activities as $k => [$title, $cat, $desc]) {
                DailyActivity::create([
                    'class_group_id' => $g->id, 'teacher_id' => $g->homeroom_teacher_id,
                    'date' => today()->subDays($k * 2), 'title' => $title, 'category' => $cat,
                    'description' => $desc, 'reflection' => 'Anak-anak antusias mengikuti kegiatan.',
                    'home_activity' => 'Ajak Ananda menceritakan kembali kegiatan hari ini di rumah.',
                ]);
            }
        }
        foreach ($students as $s) {
            DailyNote::create([
                'student_id' => $s->id, 'date' => today()->isSunday() ? today()->subDay() : today(),
                'mood' => $faker->randomElement(['ceria', 'ceria', 'biasa']),
                'meal' => $faker->randomElement(['habis', 'habis', 'setengah']),
                'drink' => 'Cukup', 'rest' => 'cukup',
                'teacher_note' => 'Ananda mengikuti kegiatan dengan baik hari ini.',
                'teacher_id' => $groups->firstWhere('id', $s->class_group_id)->homeroom_teacher_id,
            ]);
        }

        // Tagihan SPP 2 bulan + sebagian lunas
        Auth::setUser(User::role('bendahara')->first());
        $billing = app(BillingService::class);
        $billing->generateMonthly(now()->subMonth()->format('Y-m'));
        $billing->generateMonthly(now()->format('Y-m'));
        $seragam = FeeType::byCode('SERAGAM');
        $billing->bulkCreate($students->take(8)->pluck('id'), $seragam, ['title' => 'Seragam Tahun Ajaran '.$year->name, 'amount' => $seragam->default_amount, 'due_date' => now()->addDays(20)]);

        foreach (Invoice::where('period', now()->subMonth()->format('Y-m'))->get() as $inv) {
            if (rand(1, 10) <= 8) {
                $billing->recordPayment($inv, $inv->total, $faker->randomElement(['tunai', 'transfer']), now()->subMonth()->day(rand(3, 15))->toDateString());
            }
        }
        CashTransaction::create(['date' => now()->subDays(5), 'type' => 'out', 'category' => 'ATK & Bahan Ajar', 'amount' => 275000, 'description' => 'Pembelian kertas origami, krayon, dan lem', 'created_by' => auth()->id()]);
        CashTransaction::create(['date' => now()->subDays(12), 'type' => 'out', 'category' => 'Listrik, Air & Internet', 'amount' => 180000, 'description' => 'Tagihan listrik & internet bulan lalu', 'created_by' => auth()->id()]);
        CashTransaction::create(['date' => now()->subDays(20), 'type' => 'in', 'category' => 'BOP PAUD', 'amount' => 3600000, 'description' => 'Pencairan BOP PAUD tahap 2', 'created_by' => auth()->id()]);

        // Pendaftar PPDB contoh
        Auth::setUser(User::role('tu')->first());
        $period = PpdbPeriod::first();
        foreach ([['Alif Rahman Hakim', 'L', 'submitted'], ['Shafiyyah Nur', 'P', 'verified'], ['Bilal Ar Rasyid', 'L', 'accepted'], ['Kirana Larasati', 'P', 'revision']] as [$name, $g, $status]) {
            PpdbRegistration::create([
                'registration_number' => Numbering::registration(),
                'access_code' => Str::upper(Str::random(6)),
                'ppdb_period_id' => $period->id,
                'status' => $status,
                'child_name' => $name, 'gender' => $g, 'birth_place' => 'Pekalongan',
                'birth_date' => now()->subMonths(rand(40, 60)), 'religion' => 'Islam',
                'address' => 'Kedungwuni, Pekalongan',
                'father_name' => $faker->firstNameMale().' '.$faker->lastName(), 'father_phone' => '0812'.rand(10000000, 99999999),
                'mother_name' => $faker->firstNameFemale().' '.$faker->lastName(), 'mother_phone' => '0813'.rand(10000000, 99999999),
                'contact_email' => Str::slug($name, '.').'@contoh.test', 'contact_phone' => '0813'.rand(10000000, 99999999),
                'revision_note' => $status === 'revision' ? 'Foto akta kelahiran buram, mohon unggah ulang.' : null,
                'verified_at' => in_array($status, ['verified', 'accepted']) ? now() : null,
            ]);
        }

        // Berita, agenda, pengumuman
        $posts = [
            ['Kegiatan Manasik Haji Cilik Berlangsung Meriah', 'Anak-anak SPS Nurul Salam mengikuti manasik haji cilik dengan penuh semangat. Kegiatan ini mengenalkan rukun Islam kelima melalui praktik sederhana: memakai pakaian ihram, thawaf mengelilingi miniatur Ka\'bah, hingga sa\'i. Orang tua turut hadir mendampingi.'],
            ['Tips Mendampingi Anak Belajar di Rumah', 'Belajar bagi anak usia dini adalah bermain. Ayah Bunda dapat mendampingi dengan cara sederhana: membacakan buku cerita sebelum tidur, mengajak anak memasak bersama sambil berhitung, dan memberi kesempatan anak menyelesaikan tugas kecil sendiri.'],
            ['Pemeriksaan Kesehatan Gigi Bersama Puskesmas', 'Bekerja sama dengan Puskesmas Kedungwuni, seluruh peserta didik mendapatkan pemeriksaan gigi gratis serta edukasi cara menyikat gigi yang benar.'],
            ['PPDB Tahun Ajaran Baru Telah Dibuka', 'SPS Nurul Salam membuka pendaftaran peserta didik baru untuk Kelompok Bermain, Kelompok A, dan Kelompok B. Pendaftaran dapat dilakukan secara online melalui website.'],
        ];
        foreach ($posts as $k => [$title, $body]) {
            Post::create(['type' => $k === 1 ? 'artikel' : 'berita', 'title' => $title, 'body' => "{$body}\n\nKami mengucapkan terima kasih atas dukungan Ayah dan Bunda sekalian. Semoga kegiatan ini membawa manfaat bagi tumbuh kembang Ananda.", 'is_published' => true, 'published_at' => now()->subDays($k * 6 + 1), 'author_id' => auth()->id()]);
        }

        $events = [
            ['Pertemuan Wali Murid Semester Ganjil', 'pertemuan_wali', 7, '08:00'],
            ['Outing Class ke Kebun Edukasi', 'kegiatan', 14, '07:30'],
            ['Rapat Evaluasi Guru', 'rapat', 3, '12:00'],
            ['Pembagian Laporan Perkembangan', 'pembagian_laporan', 25, '08:00'],
            ['Libur Hari Besar Nasional', 'libur', 18, '00:00'],
        ];
        foreach ($events as [$title, $type, $d, $time]) {
            Event::create(['title' => $title, 'type' => $type, 'start_at' => today()->addDays($d)->setTimeFromTimeString($time), 'location' => $type === 'libur' ? null : 'SPS Nurul Salam', 'is_public' => $type !== 'rapat', 'is_holiday' => $type === 'libur', 'created_by' => auth()->id()]);
        }

        Announcement::create(['title' => 'Jadwal Pertemuan Wali Murid', 'body' => 'Assalamu\'alaikum Ayah Bunda. Pertemuan wali murid akan dilaksanakan minggu depan pukul 08.00 WIB di ruang kelas masing-masing. Mohon kehadirannya.', 'audience' => 'orang_tua', 'published_at' => now()->subDay(), 'created_by' => User::role('kepsek')->value('id')]);
        Announcement::create(['title' => 'Bawa Bekal Sehat Setiap Jumat', 'body' => 'Mulai pekan ini setiap hari Jumat adalah Hari Bekal Sehat. Mohon Ananda dibawakan bekal buah atau sayur.', 'audience' => 'semua', 'is_public' => true, 'published_at' => now()->subDays(3), 'created_by' => User::role('kepsek')->value('id')]);
        Announcement::create(['title' => 'Pengumpulan Jurnal Mingguan', 'body' => 'Bapak/Ibu guru dimohon melengkapi jurnal pembelajaran dan observasi paling lambat Sabtu.', 'audience' => 'pegawai', 'published_at' => now()->subDays(2), 'created_by' => User::role('kepsek')->value('id')]);

        // Konten halaman Profil: identitas, visi-misi, fasilitas, prestasi, mitra, struktur
        $this->call(ProfileContentDemoSeeder::class);
        $this->call(AcademicContentDemoSeeder::class);
        $this->call(HomeContentDemoSeeder::class);

        // Presensi pegawai QR: kios, kartu, dan presensi 2 pekan terakhir
        $this->call(StaffAttendanceDemoSeeder::class);

        // Contoh peran custom (matriks hak akses): koordinator kurikulum meninjau perencanaan semua kelompok.
        // Diberikan sebagai peran kedua ke guru3 — contoh pengguna berperan ganda.
        $coordinator = Role::firstOrCreate(['name' => 'koordinator_kurikulum', 'guard_name' => 'web'], [
            'label' => 'Koordinator Kurikulum',
            'description' => 'Meninjau RPPM/RPPH dan memantau jurnal kegiatan & observasi semua kelompok.',
        ]);
        $coordinator->syncPermissions(['perencanaan.lihat', 'perencanaan.setujui', 'kegiatan.lihat', 'observasi.lihat', 'jadwal.lihat', 'laporan_perkembangan.lihat']);
        User::where('email', 'guru3@sps.test')->first()?->assignRole($coordinator);

        Auth::forgetUser();
    }
}
