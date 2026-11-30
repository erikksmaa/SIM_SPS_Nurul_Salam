<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\KioskActivationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PrintController;
use App\Livewire;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. Website publik sekolah
|--------------------------------------------------------------------------
*/
Route::controller(PageController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/profil', 'about')->name('about');
    Route::get('/program', 'programs')->name('programs');
    Route::get('/berita/{post:slug}', 'newsShow')->name('news.show');
    Route::get('/galeri', 'gallery')->name('gallery');
    Route::get('/agenda', 'agenda')->name('agenda');
    Route::get('/faq', 'faq')->name('faq');
    Route::get('/kontak', 'contact')->name('contact');
    Route::get('/ppdb', 'ppdb')->name('ppdb.info');
});

Route::get('/berita', Livewire\Site\NewsIndex::class)->name('news.index');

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

    Route::middleware('role:admin,kepsek,guru,tu,bendahara')->group(function () {
        Route::get('/pegawai/izin-cuti', Livewire\Staff\Leaves::class)->name('staff.leaves');
        Route::get('/laporan', [ExportController::class, 'index'])->name('exports.index');
        Route::get('/laporan/unduh/{type}', [ExportController::class, 'download'])->name('exports.download');
        Route::get('/peserta-didik', Livewire\Students\Index::class)->name('students.index');
        Route::get('/peserta-didik/{student}', Livewire\Students\Show::class)->whereNumber('student')->name('students.show');
        Route::get('/surat', Livewire\Letters\Index::class)->name('letters.index');
        Route::get('/arsip', Livewire\Archives\Index::class)->name('archives.index');
        Route::get('/presensi-saya', Livewire\Staff\MyAttendance::class)->name('staff.my-attendance');
        Route::get('/pegawai/kartu-qr/cetak', [PrintController::class, 'staffCards'])->name('staff.cards.print');
    });

    // ---- Kepala sekolah
    Route::get('/persetujuan', Livewire\Approvals::class)->middleware('role:kepsek')->name('approvals');

    // ---- Administrator
    Route::middleware('role:admin')->group(function () {
        Route::get('/pengguna', Livewire\Admin\Users::class)->name('admin.users');
        Route::get('/pengaturan', Livewire\Admin\Settings::class)->name('admin.settings');
        Route::get('/cadangan', Livewire\Admin\Backups::class)->name('admin.backups');
        Route::get('/cadangan/{name}/unduh', [BackupController::class, 'download'])->where('name', '[A-Za-z0-9._-]+')->name('admin.backups.download');
    });
    Route::get('/audit', Livewire\Admin\ActivityLogs::class)->middleware('role:admin,kepsek')->name('admin.logs');

    // ---- Data master
    Route::get('/master/tahun-ajaran', Livewire\Master\AcademicYears::class)->middleware('role:admin,tu')->name('master.years');
    Route::get('/master/jenis-biaya', Livewire\Master\FeeTypes::class)->middleware('role:admin,bendahara')->name('master.fees');
    Route::get('/master/indikator', Livewire\Master\Indicators::class)->middleware('role:admin,kepsek')->name('master.indicators');

    // ---- Website & agenda
    Route::middleware('role:admin,tu,kepsek')->group(function () {
        Route::get('/website/berita', Livewire\Cms\Posts::class)->name('cms.posts');
        Route::get('/website/pesan-masuk', Livewire\Cms\Inquiries::class)->name('cms.inquiries');
    });
    Route::middleware('role:admin,tu')->group(function () {
        Route::get('/website/galeri', Livewire\Cms\Gallery::class)->name('cms.gallery');
        Route::get('/website/faq-testimoni', Livewire\Cms\Pages::class)->name('cms.pages');
    });
    Route::get('/agenda', Livewire\Cms\Events::class)->middleware('role:admin,tu,kepsek,guru')->name('cms.events');
    Route::get('/jadwal-harian', Livewire\Schedules\Index::class)->middleware('role:tu,kepsek,guru')->name('schedules.index');

    // ---- PPDB
    Route::middleware('role:tu,kepsek')->group(function () {
        Route::get('/ppdb/pendaftar', Livewire\Ppdb\Registrations::class)->name('ppdb.registrations');
        Route::get('/ppdb/pendaftar/{registration}', Livewire\Ppdb\RegistrationShow::class)->name('ppdb.registrations.show');
    });
    Route::get('/ppdb/periode', Livewire\Ppdb\Periods::class)->middleware('role:tu')->name('ppdb.periods');

    // ---- Peserta didik & kelompok
    Route::middleware('role:tu')->group(function () {
        Route::get('/peserta-didik/tambah', Livewire\Students\Form::class)->name('students.create');
        Route::get('/peserta-didik/{student}/ubah', Livewire\Students\Form::class)->name('students.edit');
    });
    Route::middleware('role:tu,kepsek,guru')->group(function () {
        Route::get('/kelompok', Livewire\Groups\Index::class)->name('groups.index');
        Route::get('/kelompok/{group}', Livewire\Groups\Show::class)->name('groups.show');
    });

    // ---- Kepegawaian
    Route::middleware('role:tu,kepsek')->group(function () {
        Route::get('/pegawai', Livewire\Staff\Index::class)->name('staff.index');
        Route::get('/pegawai/presensi', Livewire\Staff\Attendance::class)->name('staff.attendance');
    });
    Route::middleware('role:admin,tu')->group(function () {
        Route::get('/pegawai/kios', Livewire\Staff\Kiosks::class)->name('staff.kiosks');
        Route::get('/pegawai/jam-kerja', Livewire\Staff\WorkSchedules::class)->name('staff.schedules');
    });
    Route::get('/pegawai/kartu-qr', Livewire\Staff\QrCards::class)->middleware('role:tu')->name('staff.cards');

    // ---- Pembelajaran & presensi
    Route::middleware('role:guru')->group(function () {
        Route::get('/presensi', Livewire\Attendance\Daily::class)->name('attendance.daily');
        Route::get('/presensi/pengajuan-izin', Livewire\Attendance\LeaveRequests::class)->name('attendance.leaves');
        Route::get('/buku-penghubung', Livewire\Learning\DailyNotes::class)->name('learning.notes');
        Route::get('/pesan-wali', Livewire\Communication\Messages::class)->name('messages.index');
    });
    Route::get('/presensi/rekap', Livewire\Attendance\Recap::class)->middleware('role:guru,kepsek,tu')->name('attendance.recap');
    Route::middleware('role:guru,kepsek')->group(function () {
        Route::get('/kegiatan', Livewire\Learning\Activities::class)->name('learning.activities');
        Route::get('/observasi', Livewire\Learning\Observations::class)->name('learning.observations');
        Route::get('/perencanaan', Livewire\Learning\LessonPlans::class)->name('learning.plans');
        Route::get('/perencanaan/{plan}/cetak', [PrintController::class, 'lessonPlan'])->name('learning.plans.print');
    });
    Route::middleware('role:guru,kepsek,tu')->group(function () {
        Route::get('/laporan-perkembangan', Livewire\Reports\Index::class)->name('reports.index');
        Route::get('/laporan-perkembangan/{report}', Livewire\Reports\Edit::class)->name('reports.edit');
    });

    // ---- Keuangan
    Route::get('/keuangan/tagihan', Livewire\Finance\Invoices::class)->middleware('role:bendahara,kepsek,tu')->name('finance.invoices');
    Route::get('/keuangan/pembayaran', Livewire\Finance\Payments::class)->middleware('role:bendahara')->name('finance.payments');
    Route::get('/keuangan/kas', Livewire\Finance\Cashbook::class)->middleware('role:bendahara,kepsek')->name('finance.cash');
    Route::get('/keuangan/anggaran', Livewire\Finance\Budgets::class)->middleware('role:bendahara,kepsek')->name('finance.budgets');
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
