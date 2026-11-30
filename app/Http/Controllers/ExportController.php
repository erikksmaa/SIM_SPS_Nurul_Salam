<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\CashTransaction;
use App\Models\ClassGroup;
use App\Models\Invoice;
use App\Models\PpdbRegistration;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pelaporan & ekspor data ke CSV (dapat dibuka langsung di Excel / Google Sheets).
 */
class ExportController extends Controller
{
    /** Jenis laporan beserta role yang boleh mengunduh */
    public const REPORTS = [
        'students' => ['Buku induk peserta didik', 'Biodata lengkap anak & orang tua', ['tu', 'kepsek', 'admin']],
        'ppdb' => ['Rekap pendaftar PPDB', 'Seluruh pendaftar beserta status', ['tu', 'kepsek']],
        'attendance' => ['Rekap presensi bulanan', 'Per kelompok, per bulan', ['tu', 'kepsek', 'guru']],
        'staff' => ['Data kepegawaian', 'Pendidik & tenaga kependidikan', ['tu', 'kepsek']],
        'staff-attendance' => ['Presensi pegawai bulanan', 'Jam datang/pulang, terlambat, metode, koreksi manual', ['tu', 'kepsek']],
        'invoices' => ['Tagihan & tunggakan', 'Status pembayaran setiap tagihan', ['bendahara', 'kepsek', 'tu']],
        'cash' => ['Buku kas bulanan', 'Pemasukan & pengeluaran', ['bendahara', 'kepsek']],
    ];

    public function index(Request $request)
    {
        $user = $request->user();

        return view('exports.index', [
            'reports' => collect(self::REPORTS)->filter(fn ($r) => $user->hasRole(...$r[2])),
            'groups' => $user->hasRole('guru') ? $user->teachingGroups()->get() : ClassGroup::where('is_active', true)->get(),
        ]);
    }

    public function download(Request $request, string $type): StreamedResponse
    {
        abort_unless(isset(self::REPORTS[$type]) && $request->user()->hasRole(...self::REPORTS[$type][2]), 403);

        [$headers, $rows] = $this->{Str::camel($type)}($request);
        $filename = $type.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8 dengan benar
            fputcsv($out, $headers, ';');
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function students(Request $request): array
    {
        $rows = Student::with(['classGroup', 'guardians'])->orderBy('name')->lazy()->map(function ($s) {
            $ayah = $s->guardians->firstWhere('relation', 'ayah');
            $ibu = $s->guardians->firstWhere('relation', 'ibu');

            return [$s->nis, $s->nisn, $s->nik, $s->name, $s->nickname, $s->gender, $s->birth_place, $s->birth_date?->format('Y-m-d'),
                $s->religion, $s->classGroup?->name, $s->status_label, $s->enrolled_at?->format('Y-m-d'), $s->address,
                $ayah?->name, $ayah?->phone, $ayah?->occupation, $ibu?->name, $ibu?->phone, $ibu?->occupation];
        });

        return [['NIS', 'NISN', 'NIK', 'Nama', 'Panggilan', 'L/P', 'Tempat lahir', 'Tanggal lahir', 'Agama', 'Kelompok', 'Status', 'Tanggal masuk', 'Alamat',
            'Nama ayah', 'HP ayah', 'Pekerjaan ayah', 'Nama ibu', 'HP ibu', 'Pekerjaan ibu'], $rows];
    }

    protected function ppdb(Request $request): array
    {
        $rows = PpdbRegistration::with('period')->latest()->lazy()->map(fn ($r) => [
            $r->registration_number, $r->period->name, $r->child_name, $r->gender, $r->birth_date->format('Y-m-d'), umur($r->birth_date),
            $r->father_name, $r->mother_name, $r->contact_phone, $r->contact_email, $r->status_label, $r->created_at->format('Y-m-d H:i'),
        ]);

        return [['No. daftar', 'Periode', 'Nama anak', 'L/P', 'Tgl lahir', 'Usia', 'Ayah', 'Ibu', 'WhatsApp', 'Email', 'Status', 'Tanggal daftar'], $rows];
    }

    protected function attendance(Request $request): array
    {
        $user = $request->user();
        $groupId = (int) $request->query('kelompok');
        $group = ClassGroup::findOrFail($groupId);
        abort_if($user->hasRole('guru') && ! $group->isTaughtBy($user), 403);

        $start = Carbon::createFromFormat('Y-m-d', ($request->query('bulan') ?: now()->format('Y-m')).'-01');
        $end = $start->copy()->endOfMonth();
        $days = collect(CarbonPeriod::create($start, $end))->reject->isSunday()->values();

        $students = $group->students()->orderBy('name')->get();
        $records = Attendance::whereIn('student_id', $students->pluck('id'))->whereBetween('date', [$start, $end])->get()
            ->groupBy('student_id')->map(fn ($r) => $r->keyBy(fn ($a) => $a->date->toDateString()));

        $rows = $students->map(function ($s) use ($days, $records) {
            $r = $records[$s->id] ?? collect();
            $counts = $r->countBy('status');

            return [$s->nis, $s->name, ...$days->map(fn ($d) => $r[$d->toDateString()]->status ?? '')->all(),
                $counts['H'] ?? 0, $counts['S'] ?? 0, $counts['I'] ?? 0, $counts['A'] ?? 0];
        });

        return [['NIS', 'Nama', ...$days->map(fn ($d) => $d->format('d'))->all(), 'Hadir', 'Sakit', 'Izin', 'Alpa'], $rows];
    }

    protected function staff(Request $request): array
    {
        $rows = User::staff()->where('role', '!=', 'admin')->with('employee')->orderBy('name')->get()->map(fn ($u) => [
            $u->employee?->nip, $u->name, $u->role_label, $u->employee?->position, $u->employee?->employment_status, $u->employee?->gender,
            $u->employee?->education, $u->employee?->joined_at?->format('Y-m-d'), $u->email, $u->phone, $u->is_active ? 'Aktif' : 'Nonaktif',
        ]);

        return [['NIP/NUPTK', 'Nama', 'Peran', 'Jabatan', 'Status kepegawaian', 'L/P', 'Pendidikan', 'Mulai bertugas', 'Email', 'HP', 'Akun'], $rows];
    }

    protected function invoices(Request $request): array
    {
        $status = $request->query('status');
        $rows = Invoice::with(['student.classGroup', 'registration', 'feeType'])
            ->when($status === 'outstanding', fn ($q) => $q->outstanding())
            ->when($status === 'overdue', fn ($q) => $q->outstanding()->whereDate('due_date', '<', today()))
            ->when(in_array($status, ['paid', 'cancelled']), fn ($q) => $q->where('status', $status))
            ->latest()->lazy()->map(fn ($i) => [
                $i->number, $i->payer_name, $i->student?->classGroup?->name, $i->feeType->name, $i->title, $i->period,
                $i->amount, $i->discount, $i->paid_amount, $i->remaining, $i->due_date?->format('Y-m-d'), $i->status_label,
            ]);

        return [['No. tagihan', 'Nama', 'Kelompok', 'Jenis', 'Judul', 'Periode', 'Nominal', 'Potongan', 'Terbayar', 'Sisa', 'Jatuh tempo', 'Status'], $rows];
    }

    /** Satu baris per pegawai per tanggal yang tercatat */
    protected function staffAttendance(Request $request): array
    {
        $start = Carbon::createFromFormat('Y-m-d', ($request->query('bulan') ?: now()->format('Y-m')).'-01')->startOfMonth();

        $rows = StaffAttendance::with(['user.employee', 'recorder'])
            ->whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->orderBy('date')->get()
            ->sortBy(fn ($r) => $r->date->toDateString().'|'.$r->user?->name)
            ->map(fn (StaffAttendance $r) => [
                $r->date->format('Y-m-d'), $r->user?->name, $r->user?->employee?->position, $r->status_label,
                $r->check_in ? substr($r->check_in, 0, 5) : '', $r->check_in_method ? StaffAttendance::methodLabel($r->check_in_method) : '', $r->late_minutes,
                $r->check_out ? substr($r->check_out, 0, 5) : '', $r->check_out_method ? StaffAttendance::methodLabel($r->check_out_method) : '', $r->early_leave_minutes,
                $r->early_leave_reason, $r->no_check_out ? 'Ya' : '', $r->check_in_distance, $r->is_manual ? 'Ya' : '', $r->manual_reason, $r->recorder?->name, $r->note,
            ]);

        return [['Tanggal', 'Nama', 'Jabatan', 'Status', 'Datang', 'Metode datang', 'Terlambat (menit)', 'Pulang', 'Metode pulang', 'Pulang cepat (menit)',
            'Alasan pulang cepat', 'Tanpa presensi pulang', 'Jarak datang (m)', 'Manual', 'Alasan koreksi', 'Dikoreksi oleh', 'Catatan'], $rows];
    }

    protected function cash(Request $request): array
    {
        $start = Carbon::createFromFormat('Y-m-d', ($request->query('bulan') ?: now()->format('Y-m')).'-01');
        $rows = CashTransaction::whereBetween('date', [$start, $start->copy()->endOfMonth()])->orderBy('date')->get()->map(fn ($t) => [
            $t->date->format('Y-m-d'), $t->description, $t->category, $t->account,
            $t->type === 'in' ? $t->amount : 0, $t->type === 'out' ? $t->amount : 0,
        ]);

        return [['Tanggal', 'Keterangan', 'Kategori', 'Akun', 'Masuk', 'Keluar'], $rows];
    }
}
