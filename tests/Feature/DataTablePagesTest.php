<?php

namespace Tests\Feature;

use App\Models\ClassGroup;
use App\Models\User;
use Database\Seeders\CoreSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Setiap halaman daftar terbuka normal dengan semua filter terisi, urutan, jumlah baris, dan nilai URL yang tidak valid. */
class DataTablePagesTest extends TestCase
{
    use RefreshDatabase;

    private const DATES = ['_dari' => '2020-01-01', '_sampai' => '2030-12-31'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CoreSeeder::class, DemoSeeder::class]);
    }

    /**
     * Rute, akun, parameter filter (rentang tanggal ditulis sebagai kunci dasar => true), dan teks chip yang harus tampil.
     *
     * @return array<string, array{0: string, 1: string, 2: array<string, mixed>, 3: string|null}>
     */
    public static function pages(): array
    {
        return [
            'peserta didik' => ['students.index', 'tu', ['cari' => 'a', 'jk' => 'P', 'masuk' => true, 'alergi' => '1', 'urut' => 'nis', 'arah' => 'desc'], 'Jenis kelamin: Perempuan'],
            'pendaftar ppdb' => ['ppdb.registrations', 'tu', ['cari' => 'a', 'status' => 'submitted', 'jk' => 'L', 'usia' => '4', 'tanggal' => true, 'urut' => 'usia'], 'Usia: 4 tahun'],
            'pegawai' => ['staff.index', 'tu', ['cari' => 'a', 'peran' => 'guru', 'kepegawaian' => 'Honorer', 'akun' => '1', 'urut' => 'mulai_bertugas'], 'Peran: Guru'],
            'izin cuti pegawai' => ['staff.leaves', 'kepsek', ['status' => 'approved', 'jenis' => 'cuti', 'tanggal' => true, 'urut' => 'start_date'], 'Jenis: Cuti'],
            'izin anak' => ['attendance.leaves', 'guru', ['status' => 'approved', 'jenis' => 'S', 'tanggal' => true], 'Jenis: Sakit'],
            'kegiatan' => ['learning.activities', 'guru', ['cari' => 'a', 'kategori' => 'bermain', 'terbit' => '1', 'tanggal' => true, 'foto' => '1', 'urut' => 'title', 'arah' => 'asc'], 'Status: Terbit ke wali'],
            'observasi' => ['learning.observations', 'guru', ['cari' => 'a', 'capaian' => 'BSH', 'jenis' => 'anekdot', 'tanggal' => true, 'portofolio' => '1', 'foto' => '1'], 'Capaian: BSH'],
            'laporan perkembangan' => ['reports.index', 'guru', ['cari' => 'a', 'status' => 'belum', 'urut' => 'diperbarui'], 'Status laporan: Belum dibuat'],
            'tagihan' => ['finance.invoices', 'bendahara', ['cari' => 'a', 'status' => 'overdue', 'jatuh_tempo' => true, 'nominal_min' => '1000', 'nominal_maks' => '10000000', 'urut' => 'amount'], 'Status: Lewat jatuh tempo'],
            'pembayaran' => ['finance.payments', 'bendahara', ['cari' => 'a', 'status' => 'verified', 'metode' => 'transfer', 'tanggal' => true, 'nominal_min' => '1', 'urut' => 'amount'], 'Metode: Transfer'],
            'kas' => ['finance.cash', 'bendahara', ['cari' => 'a', 'jenis' => 'out', 'akun' => 'Kas Tunai', 'nominal_min' => '1', 'urut' => 'amount', 'arah' => 'desc'], 'Jenis: Pengeluaran'],
            'pengumuman' => ['announcements', 'kepsek', ['cari' => 'a', 'sasaran' => 'semua', 'tanggal' => true, 'penting' => '1', 'belum_dibaca' => '1', 'urut' => 'title', 'arah' => 'asc'], 'Sasaran: Semua'],
            'berita' => ['cms.posts', 'tu', ['cari' => 'a', 'jenis' => 'berita', 'status' => 'tayang', 'tanggal' => true, 'urut' => 'title'], 'Status: Tayang'],
            'galeri' => ['cms.gallery', 'tu', ['cari' => 'a', 'jenis' => 'foto', 'tampil' => '1', 'tanggal' => true, 'urut' => 'taken_at', 'arah' => 'asc'], 'Jenis: Foto'],
            'pesan masuk' => ['cms.inquiries', 'tu', ['cari' => 'a', 'status' => 'baru', 'tanggal' => true, 'urut' => 'created_at', 'arah' => 'asc'], 'Status: Baru'],
            'pengguna' => ['admin.users', 'admin', ['cari' => 'a', 'peran' => 'wali', 'akun' => '1', 'login' => true, 'belum_login' => '1', 'urut' => 'last_login_at'], 'Peran: Orang Tua'],
            'audit' => ['admin.logs', 'admin', ['cari' => 'a', 'aksi' => 'created', 'tanggal' => true], 'Aksi: '],
            'surat keluar' => ['letters.index', 'tu', ['cari' => 'a', 'status' => 'issued', 'jenis' => 'keterangan_aktif', 'tanggal' => true, 'urut' => 'number'], 'Status: Terbit'],
            'surat masuk' => ['letters.index', 'tu', ['tab' => 'masuk', 'status' => 'received', 'jenis' => 'undangan', 'tanggal' => true], 'Jenis: Undangan'],
            'arsip' => ['archives.index', 'tu', ['cari' => 'a', 'kategori' => 'legalitas', 'akses' => 'semua_pegawai', 'tanggal' => true, 'urut' => 'size'], 'Kategori: Legalitas & perizinan'],
            'rppm rpph' => ['learning.plans', 'guru', ['cari' => 'a', 'jenis' => 'rppm', 'status' => 'approved', 'tanggal' => true, 'urut' => 'theme'], 'Jenis: RPPM'],
            'rekap presensi' => ['attendance.recap', 'guru', ['cari' => 'a', 'status' => 'S', 'urut' => 'hadir', 'arah' => 'desc'], 'Punya catatan: Sakit'],
            'presensi pegawai' => ['staff.attendance', 'tu', ['cari' => 'a', 'peran' => 'guru', 'status' => 'A', 'terlambat' => '1', 'tanpa_pulang' => '1', 'urut' => 'terlambat'], 'Pernah terlambat'],
            'buku penghubung' => ['learning.notes', 'guru', ['cari' => 'a', 'isian' => 'belum', 'suasana' => 'ceria', 'balasan' => '1'], 'Isian hari ini: Belum diisi'],
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     */
    #[DataProvider('pages')]
    public function test_list_page_renders_with_all_filters(string $route, string $role, array $params, ?string $chip): void
    {
        $user = User::where('email', "{$role}@sps.test")->sole();

        $query = ['baris' => 10];
        foreach ($params as $key => $value) {
            if ($value === true) {
                foreach (self::DATES as $suffix => $date) {
                    $query[$key.$suffix] = $date;
                }
            } else {
                $query[$key] = $value;
            }
        }

        $response = $this->actingAs($user)->get(route($route, $query))->assertOk();
        if ($chip) {
            $response->assertSee($chip);
        }

        // Nilai URL tidak valid diabaikan tanpa error
        $this->actingAs($user)->get(route($route, ['urut' => 'password', 'arah' => 'x', 'baris' => 'abc', 'status' => 'zzz', 'tanggal_dari' => 'kemarin', 'nominal_min' => '-1', 'cari' => ['a']]))
            ->assertOk();
    }

    public function test_group_members_page_filters(): void
    {
        $group = ClassGroup::whereHas('students')->firstOrFail();

        $this->actingAs(User::where('email', 'tu@sps.test')->sole())
            ->get(route('groups.show', ['group' => $group, 'cari' => 'a', 'jk' => 'L', 'alergi' => '1', 'urut' => 'usia']))
            ->assertOk()->assertSee('Jenis kelamin: Laki-laki');
    }
}
