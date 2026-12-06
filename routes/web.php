<?php

use App\Http\Controllers\AcademicPageController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\KioskActivationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SitemapController;
use App\Livewire;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. Website publik sekolah
|--------------------------------------------------------------------------
*/
Route::controller(PageController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/profil/sejarah', 'profile')->defaults('tab', 'sejarah')->name('profile.history');
    Route::get('/profil/visi-misi', 'profile')->defaults('tab', 'visi-misi')->name('profile.vision');
    Route::get('/profil/struktur', 'profile')->defaults('tab', 'struktur')->name('profile.structure');
    Route::get('/profil/fasilitas', 'profile')->defaults('tab', 'fasilitas')->name('profile.facilities');
    Route::get('/profil/prestasi', 'profile')->defaults('tab', 'prestasi')->name('profile.achievements');
    Route::get('/profil/mitra', 'profile')->defaults('tab', 'mitra')->name('profile.partners');
    Route::get('/guru-dan-staf', 'teachers')->name('teachers');
    Route::get('/berita/{post:slug}', 'newsShow')->name('news.show');
    Route::get('/galeri', 'gallery')->name('gallery');
    Route::get('/faq', 'faq')->name('faq');
    Route::get('/kontak', 'contact')->name('contact');
    Route::get('/kontak/lokasi', 'location')->name('site.location');
    Route::get('/ppdb', 'ppdb')->name('ppdb.info');
});

Route::get('/berita', Livewire\Site\NewsIndex::class)->name('news.index');

// Kontak & layanan: saran & pengaduan (tiket), pencarian situs
Route::get('/saran-pengaduan', Livewire\Site\FeedbackForm::class)->name('site.feedback');
Route::get('/saran-pengaduan/cek', Livewire\Site\FeedbackCheck::class)->name('site.feedback.check');
Route::get('/cari', SearchController::class)->middleware('throttle:60,1')->name('site.search');

// Akademik: kegiatan anak, pembelajaran per kelas, agenda & kalender, dokumen sekolah
Route::controller(AcademicPageController::class)->group(function () {
    Route::get('/akademik/kegiatan', 'activities')->name('site.activities');
    Route::get('/akademik/pembelajaran', 'learning')->name('site.learning');
    Route::get('/akademik/pembelajaran/{group}', 'learningShow')->name('site.learning.show');
    Route::get('/akademik/materi/{material}/berkas', 'learningFile')->name('site.learning.file');
    Route::get('/agenda', 'agenda')->name('agenda');
    Route::get('/dokumen', 'documents')->name('site.documents');
    Route::get('/dokumen/{document}/unduh', 'documentDownload')->middleware('throttle:30,1')->name('site.documents.download');
});
Route::permanentRedirect('/program', '/akademik/kegiatan')->name('programs');

// SEO: peta situs & robots (public/robots.txt statis dihapus agar rute ini yang dipakai)
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

// URL lama tetap hidup (nama rute "about" dipakai di banyak tempat)
Route::permanentRedirect('/profil', '/profil/sejarah')->name('about');

// Katalog komponen website publik — hanya untuk pengembangan lokal, tidak terdaftar di produksi
if (app()->environment('local', 'testing')) {
    Route::view('/_komponen', 'public.components-preview')->name('site.components');
}

/*
|--------------------------------------------------------------------------
| 2. Portal pendaftaran (PPDB online)
|--------------------------------------------------------------------------
*/
Route::get('/ppdb/daftar', Livewire\Ppdb\Register::class)->name('ppdb.register');
Route::get('/ppdb/status', Livewire\Ppdb\Status::class)->name('ppdb.status');

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', Livewire\Auth\Login::class)->name('login');
    Route::get('/lupa-password', Livewire\Auth\ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', Livewire\Auth\ResetPassword::class)->name('password.reset');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Presensi pegawai dengan QR
|--------------------------------------------------------------------------
| Kios tidak memakai login pengguna; aksesnya dikunci ke perangkat lewat cookie terenkripsi.
| Halaman pindai memvalidasi token QR sebelum login (lihat Livewire\Staff\Scan).
*/
Route::get('/kios/aktivasi/{token}', [KioskActivationController::class, 'show'])->middleware('throttle:20,1')->name('kiosk.activate');
Route::post('/kios/aktivasi/{token}', [KioskActivationController::class, 'store'])->middleware('throttle:20,1')->name('kiosk.activate.store');
Route::get('/kios/{kiosk}', Livewire\Kiosk\Screen::class)->whereNumber('kiosk')->name('kiosk.show');
Route::get('/presensi/scan', Livewire\Staff\Scan::class)->middleware('throttle:presensi-scan')->name('staff.scan');

/*
|--------------------------------------------------------------------------
| 3. Back office (pegawai) — prefix /app
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->prefix('app')->group(function () {

    // ---- Umum (semua pengguna yang login)
    Route::get('/', Livewire\Dashboard::class)->name('dashboard');
    Route::get('/profil', Livewire\Profile::class)->name('profile');
    Route::get('/notifikasi', Livewire\Notifications::class)->name('notifications');
    Route::get('/pengumuman', Livewire\Communication\Announcements::class)->name('announcements');
    Route::get('/berkas/{type}/{id}', FileController::class)->name('files.show');
    Route::get('/laporan-perkembangan/{report}/cetak', [PrintController::class, 'report'])->name('reports.print');
    Route::get('/keuangan/kuitansi/{payment}', [PrintController::class, 'receipt'])->name('finance.receipt');
    Route::get('/surat/{letter}/cetak', [PrintController::class, 'letter'])->name('letters.print');

    // ---- Semua pegawai (dikunci di kode, bukan dari matriks)
    Route::middleware('staff')->group(function () {
        Route::get('/presensi-saya', Livewire\Staff\MyAttendance::class)->name('staff.my-attendance');
        Route::get('/pegawai/kartu-qr/cetak', [PrintController::class, 'staffCards'])->name('staff.cards.print');
    });
    Route::get('/pegawai/izin-cuti', Livewire\Staff\Leaves::class)->middleware('permission:izin_cuti.lihat')->name('staff.leaves');
    Route::get('/laporan', [ExportController::class, 'index'])->middleware('permission:laporan_ekspor.lihat')->name('exports.index');
    Route::get('/laporan/unduh/{type}', [ExportController::class, 'download'])->middleware('permission:laporan_ekspor.lihat')->name('exports.download');
    Route::middleware('permission:peserta_didik.lihat')->group(function () {
        Route::get('/peserta-didik', Livewire\Students\Index::class)->name('students.index');
        Route::get('/peserta-didik/{student}', Livewire\Students\Show::class)->whereNumber('student')->name('students.show');
    });
    Route::get('/surat', Livewire\Letters\Index::class)->middleware('permission:surat.lihat')->name('letters.index');
    Route::get('/arsip', Livewire\Archives\Index::class)->middleware('permission:arsip.lihat')->name('archives.index');

    // ---- Kepala sekolah
    Route::get('/persetujuan', Livewire\Approvals::class)->middleware('permission:persetujuan.lihat')->name('approvals');

    // ---- Administrator
    Route::get('/pengguna', Livewire\Admin\Users::class)->middleware('permission:pengguna.lihat')->name('admin.users');
    Route::get('/peran', Livewire\Admin\Roles::class)->middleware('permission:hak_akses.lihat')->name('admin.roles');
    Route::get('/pengaturan', Livewire\Admin\Settings::class)->middleware('permission:pengaturan.lihat')->name('admin.settings');
    Route::middleware('permission:cadangan.lihat')->group(function () {
        Route::get('/cadangan', Livewire\Admin\Backups::class)->name('admin.backups');
        Route::get('/cadangan/{name}/unduh', [BackupController::class, 'download'])->where('name', '[A-Za-z0-9._-]+')->name('admin.backups.download');
    });
    Route::get('/audit', Livewire\Admin\ActivityLogs::class)->middleware('permission:audit.lihat')->name('admin.logs');

    // ---- Data master
    Route::get('/master/tahun-ajaran', Livewire\Master\AcademicYears::class)->middleware('permission:tahun_ajaran.lihat')->name('master.years');
    Route::get('/master/jenis-biaya', Livewire\Master\FeeTypes::class)->middleware('permission:jenis_biaya.lihat')->name('master.fees');
    Route::get('/master/indikator', Livewire\Master\Indicators::class)->middleware('permission:indikator.lihat')->name('master.indicators');

    // ---- Website & agenda
    Route::get('/website/berita', Livewire\Cms\Posts::class)->middleware('permission:berita.lihat')->name('cms.posts');
    Route::get('/website/pesan-masuk', Livewire\Cms\Inquiries::class)->middleware('permission:pesan_masuk.lihat')->name('cms.inquiries');
    Route::get('/website/saran-pengaduan', Livewire\Cms\FeedbackTickets::class)->middleware('permission:pengaduan.lihat')->name('cms.feedback');
    Route::get('/website/galeri', Livewire\Cms\Gallery::class)->middleware('permission:galeri.lihat')->name('cms.gallery');
    Route::get('/website/faq-testimoni', Livewire\Cms\Pages::class)->middleware('permission:faq_testimoni.lihat')->name('cms.pages');
    Route::get('/website/profil', Livewire\Cms\SchoolProfile::class)->middleware('permission:profil_sekolah.lihat')->name('cms.profile');
    Route::get('/website/fasilitas', Livewire\Cms\Facilities::class)->middleware('permission:fasilitas.lihat')->name('cms.facilities');
    Route::get('/website/prestasi', Livewire\Cms\Achievements::class)->middleware('permission:prestasi.lihat')->name('cms.achievements');
    Route::get('/website/mitra', Livewire\Cms\Partners::class)->middleware('permission:mitra.lihat')->name('cms.partners');
    Route::get('/website/guru-staf', Livewire\Cms\StaffProfiles::class)->middleware('permission:profil_sekolah.lihat')->name('cms.staff');
    Route::get('/website/kegiatan-anak', Livewire\Cms\SchoolPrograms::class)->middleware('permission:program_kegiatan.lihat')->name('cms.programs');
    Route::get('/website/dokumen', Livewire\Cms\Documents::class)->middleware('permission:dokumen_publik.lihat')->name('cms.documents');
    Route::get('/agenda', Livewire\Cms\Events::class)->middleware('permission:agenda.lihat')->name('cms.events');
    Route::get('/jadwal-harian', Livewire\Schedules\Index::class)->middleware('permission:jadwal.lihat')->name('schedules.index');

    // ---- PPDB
    Route::middleware('permission:ppdb.lihat')->group(function () {
        Route::get('/ppdb/pendaftar', Livewire\Ppdb\Registrations::class)->name('ppdb.registrations');
        Route::get('/ppdb/pendaftar/{registration}', Livewire\Ppdb\RegistrationShow::class)->name('ppdb.registrations.show');
    });
    Route::get('/ppdb/periode', Livewire\Ppdb\Periods::class)->middleware('permission:periode_ppdb.lihat')->name('ppdb.periods');

    // ---- Peserta didik & kelompok
    Route::middleware('permission:peserta_didik.kelola')->group(function () {
        Route::get('/peserta-didik/tambah', Livewire\Students\Form::class)->name('students.create');
        Route::get('/peserta-didik/{student}/ubah', Livewire\Students\Form::class)->name('students.edit');
    });
    Route::middleware('permission:kelompok.lihat')->group(function () {
        Route::get('/kelompok', Livewire\Groups\Index::class)->name('groups.index');
        Route::get('/kelompok/{group}', Livewire\Groups\Show::class)->name('groups.show');
    });

    // ---- Kepegawaian
    Route::get('/pegawai', Livewire\Staff\Index::class)->middleware('permission:pegawai.lihat')->name('staff.index');
    Route::get('/pegawai/presensi', Livewire\Staff\Attendance::class)->middleware('permission:presensi_pegawai.lihat')->name('staff.attendance');
    Route::get('/pegawai/kios', Livewire\Staff\Kiosks::class)->middleware('permission:kios.lihat')->name('staff.kiosks');
    Route::get('/pegawai/jam-kerja', Livewire\Staff\WorkSchedules::class)->middleware('permission:jam_kerja.lihat')->name('staff.schedules');
    Route::get('/pegawai/kartu-qr', Livewire\Staff\QrCards::class)->middleware('permission:kartu_qr.lihat')->name('staff.cards');

    // ---- Pembelajaran & presensi
    Route::get('/presensi', Livewire\Attendance\Daily::class)->middleware('permission:presensi_anak.lihat')->name('attendance.daily');
    Route::get('/presensi/pengajuan-izin', Livewire\Attendance\LeaveRequests::class)->middleware('permission:izin_anak.lihat')->name('attendance.leaves');
    Route::get('/buku-penghubung', Livewire\Learning\DailyNotes::class)->middleware('permission:buku_penghubung.lihat')->name('learning.notes');
    Route::get('/pesan-wali', Livewire\Communication\Messages::class)->middleware('permission:pesan_wali.lihat')->name('messages.index');
    Route::get('/presensi/rekap', Livewire\Attendance\Recap::class)->middleware('permission:rekap_presensi.lihat')->name('attendance.recap');
    Route::get('/kegiatan', Livewire\Learning\Activities::class)->middleware('permission:kegiatan.lihat')->name('learning.activities');
    Route::get('/observasi', Livewire\Learning\Observations::class)->middleware('permission:observasi.lihat')->name('learning.observations');
    Route::get('/materi-pembelajaran', Livewire\Learning\Materials::class)->middleware('permission:materi_ajar.lihat')->name('learning.materials');
    Route::middleware('permission:perencanaan.lihat')->group(function () {
        Route::get('/perencanaan', Livewire\Learning\LessonPlans::class)->name('learning.plans');
        Route::get('/perencanaan/{plan}/cetak', [PrintController::class, 'lessonPlan'])->name('learning.plans.print');
    });
    Route::middleware('permission:laporan_perkembangan.lihat')->group(function () {
        Route::get('/laporan-perkembangan', Livewire\Reports\Index::class)->name('reports.index');
        Route::get('/laporan-perkembangan/{report}', Livewire\Reports\Edit::class)->name('reports.edit');
    });

    // ---- Keuangan
    Route::get('/keuangan/tagihan', Livewire\Finance\Invoices::class)->middleware('permission:tagihan.lihat')->name('finance.invoices');
    Route::get('/keuangan/pembayaran', Livewire\Finance\Payments::class)->middleware('permission:pembayaran.lihat')->name('finance.payments');
    Route::get('/keuangan/kas', Livewire\Finance\Cashbook::class)->middleware('permission:kas.lihat')->name('finance.cash');
    Route::get('/keuangan/anggaran', Livewire\Finance\Budgets::class)->middleware('permission:anggaran.lihat')->name('finance.budgets');
});

/*
|--------------------------------------------------------------------------
| 4. Portal orang tua / wali — prefix /portal
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:wali'])->prefix('portal')->name('parent.')->group(function () {
    Route::get('/', Livewire\Portal\Home::class)->name('home');
    Route::get('/kehadiran', Livewire\Portal\Attendance::class)->name('attendance');
    Route::get('/kegiatan', Livewire\Portal\Activities::class)->name('activities');
    Route::get('/perkembangan', Livewire\Portal\Development::class)->name('development');
    Route::get('/tagihan', Livewire\Portal\Bills::class)->name('bills');
    Route::get('/pesan', Livewire\Portal\Messages::class)->name('messages');
    Route::get('/surat', Livewire\Portal\Letters::class)->name('letters');
});
