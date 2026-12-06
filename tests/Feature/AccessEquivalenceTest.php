<?php

namespace Tests\Feature;

use App\Http\Controllers\ExportController;
use App\Models\AcademicYear;
use App\Models\Archive;
use App\Models\ClassGroup;
use App\Models\DevelopmentReport;
use App\Models\Invoice;
use App\Models\LessonPlan;
use App\Models\Letter;
use App\Models\Payment;
use App\Models\PpdbRegistration;
use App\Models\Student;
use App\Models\User;
use App\Services\BillingService;
use App\Support\Menu;
use Database\Seeders\CoreSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Bukti bahwa hak akses setelah migrasi ke matriks peran × izin IDENTIK dengan sebelumnya.
 *
 * Fixture `tests/Fixtures/akses-sebelum-migrasi.json` direkam dari sistem lama (kolom users.role,
 * middleware role:, Gate). Tes ini menghitung ulang peta akses dari sistem saat ini lalu
 * membandingkannya. Rekam ulang hanya dengan sengaja: REKAM_AKSES=1 php artisan test --filter=AccessEquivalenceTest
 */
class AccessEquivalenceTest extends TestCase
{
    use RefreshDatabase;

    private const FIXTURE = __DIR__.'/../Fixtures/akses-sebelum-migrasi.json';

    private const ROLES = ['admin', 'kepsek', 'guru', 'tu', 'bendahara', 'wali'];

    /**
     * Rute yang tidak ikut dibandingkan: berkas privat & unduhan cadangan (punya tes sendiri),
     * serta halaman yang baru ada bersama matriks hak akses.
     */
    private const SKIPPED_ROUTES = ['files.show', 'admin.backups.download', 'admin.roles', 'cms.profile', 'cms.facilities', 'cms.achievements', 'cms.partners', 'cms.staff', 'cms.programs', 'cms.documents', 'learning.materials', 'cms.feedback'];

    public function test_access_is_identical_to_the_pre_migration_snapshot(): void
    {
        $this->seed([CoreSeeder::class, DemoSeeder::class]);

        $current = $this->collect();

        if (getenv('REKAM_AKSES') || ! is_file(self::FIXTURE)) {
            if (! is_dir(dirname(self::FIXTURE))) {
                mkdir(dirname(self::FIXTURE), 0777, true);
            }
            file_put_contents(self::FIXTURE, json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
            $this->markTestSkipped('Fixture akses direkam ulang: '.self::FIXTURE);
        }

        $expected = json_decode(file_get_contents(self::FIXTURE), true);
        $expected['menu'] = array_map(
            fn (array $sections) => array_map(fn (array $labels) => array_map(fn (string $label) => self::RENAMED_MENU_ITEMS[$label] ?? $label, $labels), $sections),
            $expected['menu'],
        );

        foreach (array_keys($expected) as $section) {
            $this->assertEquals($expected[$section], $current[$section], "Bagian '{$section}' berbeda dari sebelum migrasi.");
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function collect(): array
    {
        $users = collect(self::ROLES)->mapWithKeys(fn ($role) => [$role => User::where('email', "{$role}@sps.test")->sole()]);
        $this->createRecordsMissingFromDemoData($users['guru']);
        $urls = $this->routeUrls($users['guru']);

        $snapshot = ['routes' => [], 'abilities' => [], 'menu' => [], 'exports' => [], 'archive_levels' => [], 'students_accessible' => []];

        foreach ($urls as $name => $url) {
            foreach ($users as $role => $user) {
                $snapshot['routes'][$name][$role] = $this->actingAs($user)->get($url)->getStatusCode();
            }
            auth()->logout();
        }

        foreach ($this->abilities() as $ability) {
            foreach ($users as $role => $user) {
                $snapshot['abilities'][$ability][$role] = $this->allows($user, $ability);
            }
        }

        foreach ($users as $role => $user) {
            $this->actingAs($user);
            $snapshot['menu'][$role] = collect(Menu::for($user))
                ->map(fn ($items) => array_values(array_diff(array_column($items, 0), self::NEW_MENU_ITEMS)))
                ->all();
            $snapshot['exports'][$role] = array_keys(array_filter(ExportController::REPORTS, fn ($report) => $this->canExport($user, $report)));
            $snapshot['archive_levels'][$role] = collect(array_keys(Archive::ACCESS))
                ->filter(fn (string $level) => (new Archive(['access' => $level]))->isAccessibleBy($user))
                ->values()->all();
            $snapshot['students_accessible'][$role] = Student::all()->filter(fn (Student $s) => $s->isAccessibleBy($user))->count();
        }

        return $snapshot;
    }

    /**
     * Data demo belum memuat laporan perkembangan, RPPM, dan surat; buat satu masing-masing
     * di kelompok guru agar rute detail & cetaknya ikut diperiksa.
     */
    private function createRecordsMissingFromDemoData(User $teacher): void
    {
        $group = $teacher->teachingGroups()->first();
        $student = Student::where('class_group_id', $group->id)->firstOrFail();

        DevelopmentReport::create([
            'student_id' => $student->id, 'academic_year_id' => AcademicYear::current()->id,
            'class_group_id' => $group->id, 'status' => 'published',
        ]);
        LessonPlan::create([
            'type' => 'rppm', 'theme' => 'Tanaman di sekitarku', 'start_date' => today(), 'end_date' => today()->addDays(4),
            'class_group_id' => $group->id, 'created_by' => $teacher->id,
        ]);
        Letter::create([
            'type' => 'keterangan', 'subject' => 'Surat keterangan aktif', 'letter_date' => today(),
            'direction' => 'out', 'status' => 'issued', 'student_id' => $student->id,
        ]);
    }

    /**
     * Kuitansi yang dipakai: pembayaran terverifikasi milik anak akun wali demo. Data demo melunasi
     * tagihan secara acak (80%), jadi pembayaran dipilih/dibuat secara pasti agar hasilnya stabil.
     */
    private function verifiedPaymentOfDemoParent(): int
    {
        $parent = User::where('email', 'wali@sps.test')->sole();
        $invoice = Invoice::whereIn('student_id', $parent->children()->pluck('id'))->orderBy('id')->firstOrFail();

        $paymentId = Payment::where('invoice_id', $invoice->id)->where('status', 'verified')->value('id');
        if ($paymentId) {
            return $paymentId;
        }

        $this->actingAs(User::where('email', 'bendahara@sps.test')->sole());

        return app(BillingService::class)->recordPayment($invoice, $invoice->total, 'tunai', today()->toDateString())->id;
    }

    /**
     * URL untuk setiap rute GET yang butuh login, parameternya diisi dari data demo milik guru.
     *
     * @return array<string, string>
     */
    private function routeUrls(User $teacher): array
    {
        $group = $teacher->teachingGroups()->first() ?? ClassGroup::firstOrFail();
        $params = [
            'student' => Student::where('class_group_id', $group->id)->value('id'),
            'group' => $group->id,
            'report' => DevelopmentReport::where('class_group_id', $group->id)->value('id') ?? DevelopmentReport::value('id'),
            'registration' => PpdbRegistration::value('id'),
            'plan' => LessonPlan::value('id'),
            'letter' => Letter::value('id'),
            'payment' => $this->verifiedPaymentOfDemoParent(),
            'type' => 'students',
        ];

        $urls = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            $isPrivate = in_array('auth', $route->gatherMiddleware(), true);
            if (! $isPrivate || ! in_array('GET', $route->methods(), true) || in_array($route->getName(), self::SKIPPED_ROUTES, true) || ! $route->getName()) {
                continue;
            }

            $needed = array_intersect_key($params, array_flip($route->parameterNames()));
            if (count($needed) !== count($route->parameterNames()) || in_array(null, $needed, true)) {
                continue;
            }

            $urls[$route->getName()] = route($route->getName(), $needed);
        }
        ksort($urls);

        return $urls;
    }

    /**
     * Daftar kemampuan lama (Gate) yang harus tetap berperilaku sama.
     *
     * @return list<string>
     */
    private function abilities(): array
    {
        return [
            'kelola-pengguna', 'kelola-website', 'kelola-master', 'kelola-ppdb', 'putuskan-ppdb', 'kelola-siswa', 'lihat-siswa',
            'kelola-kelompok', 'kelola-pegawai', 'setujui', 'kelola-presensi', 'kelola-pembelajaran', 'kelola-keuangan', 'lihat-keuangan',
            'kelola-pengumuman', 'lihat-audit', 'kelola-surat', 'kelola-arsip', 'kelola-jadwal', 'kelola-backup', 'kelola-kios',
            'kelola-kartu-qr', 'kelola-presensi-pegawai',
        ];
    }

    /**
     * Gate lama => izin baru yang menggantikannya. `setujui` dan `kelola-keuangan` dulu satu Gate
     * untuk beberapa modul; di sini diwakili satu izin, sisanya diperiksa lewat rute & menu.
     */
    private const LEGACY_ABILITIES = [
        'kelola-pengguna' => 'pengguna.kelola',
        'kelola-website' => 'berita.kelola',
        'kelola-master' => 'tahun_ajaran.kelola',
        'kelola-ppdb' => 'ppdb.kelola',
        'putuskan-ppdb' => 'ppdb.setujui',
        'kelola-siswa' => 'peserta_didik.kelola',
        'lihat-siswa' => 'peserta_didik.lihat',
        'kelola-kelompok' => 'kelompok.kelola',
        'kelola-pegawai' => 'pegawai.kelola',
        'setujui' => 'anggaran.setujui',
        'kelola-presensi' => 'presensi_anak.kelola',
        'kelola-pembelajaran' => 'perencanaan.kelola',
        'kelola-keuangan' => 'tagihan.kelola',
        'lihat-keuangan' => 'tagihan.lihat',
        'kelola-pengumuman' => 'pengumuman.kelola',
        'lihat-audit' => 'audit.lihat',
        'kelola-surat' => 'surat.kelola',
        'kelola-arsip' => 'arsip.kelola',
        'kelola-jadwal' => 'jadwal.kelola',
        'kelola-backup' => 'cadangan.kelola',
        'kelola-kios' => 'kios.kelola',
        'kelola-kartu-qr' => 'kartu_qr.kelola',
        'kelola-presensi-pegawai' => 'presensi_pegawai.kelola',
    ];

    /** Menu yang baru ditambahkan bersama matriks hak akses (belum ada sebelum migrasi). */
    private const NEW_MENU_ITEMS = ['Peran & Hak Akses', 'Profil Sekolah', 'Sarana & Fasilitas', 'Prestasi', 'Mitra & CSR', 'Guru & Staf (Web)', 'Materi Pembelajaran', 'Katalog Kegiatan', 'Dokumen Sekolah', 'Saran & Pengaduan'];

    /** Menu yang sengaja diganti namanya (hak akses kini punya halaman sendiri). */
    private const RENAMED_MENU_ITEMS = ['Pengguna & Hak Akses' => 'Pengguna'];

    private function allows(User $user, string $ability): bool
    {
        return Gate::forUser($user)->allows(self::LEGACY_ABILITIES[$ability]);
    }

    /**
     * @param  array{0: string, 1: string, 2: string}  $report
     */
    private function canExport(User $user, array $report): bool
    {
        return $user->can($report[2]);
    }
}
