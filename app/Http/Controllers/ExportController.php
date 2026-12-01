<?php

namespace App\Http\Controllers;

use App\Models\CashTransaction;
use App\Models\ClassGroup;
use App\Models\Invoice;
use App\Models\PpdbRegistration;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\User;
use App\Support\Exports\AttendanceRecapCsv;
use App\Support\Exports\CashCsv;
use App\Support\Exports\Csv;
use App\Support\Exports\InvoicesCsv;
use App\Support\Exports\PpdbCsv;
use App\Support\Exports\StaffAttendanceCsv;
use App\Support\Exports\StaffCsv;
use App\Support\Exports\StudentsCsv;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pelaporan & ekspor data ke CSV (dapat dibuka langsung di Excel / Google Sheets).
 * Kolom tiap laporan didefinisikan di App\Support\Exports agar sama dengan ekspor dari halaman daftar.
 */
class ExportController extends Controller
{
    /** Jenis laporan beserta role yang boleh mengunduh */
    public const REPORTS = [
        'students' => ['Buku induk peserta didik', 'Biodata lengkap anak & orang tua', 'peserta_didik.ekspor'],
        'ppdb' => ['Rekap pendaftar PPDB', 'Seluruh pendaftar beserta status', 'ppdb.ekspor'],
        'attendance' => ['Rekap presensi bulanan', 'Per kelompok, per bulan', 'rekap_presensi.ekspor'],
        'staff' => ['Data kepegawaian', 'Pendidik & tenaga kependidikan', 'pegawai.ekspor'],
        'staff-attendance' => ['Presensi pegawai bulanan', 'Jam datang/pulang, terlambat, metode, koreksi manual', 'presensi_pegawai.ekspor'],
        'invoices' => ['Tagihan & tunggakan', 'Status pembayaran setiap tagihan', 'tagihan.ekspor'],
        'cash' => ['Buku kas bulanan', 'Pemasukan & pengeluaran', 'kas.ekspor'],
    ];

    public function index(Request $request)
    {
        $user = $request->user();

        return view('exports.index', [
            'reports' => collect(self::REPORTS)->filter(fn ($r) => $user->can($r[2])),
            'groups' => $user->isLimitedToTaughtGroups() ? $user->teachingGroups()->get() : ClassGroup::where('is_active', true)->get(),
        ]);
    }

    public function download(Request $request, string $type): StreamedResponse
    {
        abort_unless(isset(self::REPORTS[$type]) && $request->user()->can(self::REPORTS[$type][2]), 403);

        [$headers, $rows] = $this->{Str::camel($type)}($request);

        return Csv::download($type, $headers, $rows);
    }

    /** Guru hanya mengunduh anak di kelompok yang diampu (aturan data yang dikunci di kode). */
    protected function students(Request $request): array
    {
        $user = $request->user();
        $rows = Student::with(StudentsCsv::WITH)
            ->when($user->isLimitedToTaughtGroups(), fn ($q) => $q->whereIn('class_group_id', $user->teachingGroups()->pluck('id')))
            ->orderBy('name')->lazy()->map(StudentsCsv::row(...));

        return [StudentsCsv::headers(), $rows];
    }

    protected function ppdb(Request $request): array
    {
        return [PpdbCsv::headers(), PpdbRegistration::with(PpdbCsv::WITH)->latest()->lazy()->map(PpdbCsv::row(...))];
    }

    protected function attendance(Request $request): array
    {
        $user = $request->user();
        $group = ClassGroup::findOrFail((int) $request->query('kelompok'));
        abort_if($user->isLimitedToTaughtGroups() && ! $group->isTaughtBy($user), 403);

        $month = Carbon::createFromFormat('Y-m-d', ($request->query('bulan') ?: now()->format('Y-m')).'-01');

        return AttendanceRecapCsv::build($month, $group->students()->orderBy('name')->get());
    }

    protected function staff(Request $request): array
    {
        $rows = User::whereHas('roles', fn ($q) => $q->whereNotIn('name', ['admin', 'wali']))->with(StaffCsv::WITH)->orderBy('name')->get()->map(StaffCsv::row(...));

        return [StaffCsv::headers(), $rows];
    }

    protected function invoices(Request $request): array
    {
        $status = $request->query('status');
        $rows = Invoice::with(InvoicesCsv::WITH)
            ->when($status === 'outstanding', fn ($q) => $q->outstanding())
            ->when($status === 'overdue', fn ($q) => $q->outstanding()->whereDate('due_date', '<', today()))
            ->when(in_array($status, ['paid', 'cancelled']), fn ($q) => $q->where('status', $status))
            ->latest()->lazy()->map(InvoicesCsv::row(...));

        return [InvoicesCsv::headers(), $rows];
    }

    /** Satu baris per pegawai per tanggal yang tercatat */
    protected function staffAttendance(Request $request): array
    {
        $start = Carbon::createFromFormat('Y-m-d', ($request->query('bulan') ?: now()->format('Y-m')).'-01')->startOfMonth();

        $rows = StaffAttendance::with(StaffAttendanceCsv::WITH)
            ->whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->orderBy('date')->get()
            ->sortBy(fn ($r) => $r->date->toDateString().'|'.$r->user?->name)
            ->map(StaffAttendanceCsv::row(...));

        return [StaffAttendanceCsv::headers(), $rows];
    }

    protected function cash(Request $request): array
    {
        $start = Carbon::createFromFormat('Y-m-d', ($request->query('bulan') ?: now()->format('Y-m')).'-01');
        $rows = CashTransaction::whereBetween('date', [$start, $start->copy()->endOfMonth()])->orderBy('date')->get()->map(CashCsv::row(...));

        return [CashCsv::headers(), $rows];
    }
}
