<?php

namespace App\Livewire;

use App\Livewire\Concerns\Toasts;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\CashTransaction;
use App\Models\ClassGroup;
use App\Models\DailyActivity;
use App\Models\DevelopmentReport;
use App\Models\Event;
use App\Models\Inquiry;
use App\Models\Invoice;
use App\Models\Observation;
use App\Models\Payment;
use App\Models\PpdbRegistration;
use App\Models\StaffAttendance;
use App\Models\StaffLeave;
use App\Models\Student;
use App\Models\StudentLeaveRequest;
use App\Models\User;
use App\Services\StaffAttendanceService;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Dashboard per role. Setiap role mendapat ringkasan sesuai tanggung jawabnya.
 */
#[Layout('components.layouts.app')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    use Toasts;

    public function mount()
    {
        if (auth()->user()->isParent()) {
            return $this->redirectRoute('parent.home', navigate: true);
        }
    }

    /**
     * Presensi satu klik dari dashboard (metode "dashboard"). Hanya tersedia bila pengaturan
     * "Wajib presensi QR" dimatikan; aturan jam kerja, libur, dan cuti tetap berlaku.
     * Pulang lebih awal tidak bisa lewat dashboard karena butuh alasan — gunakan Pindai QR.
     */
    public function checkIn(StaffAttendanceService $service): void
    {
        if (StaffAttendanceService::qrRequired()) {
            $this->toast('Presensi wajib memindai QR di kios sekolah.', 'error');

            return;
        }

        $result = $service->record(auth()->user(), 'dashboard', ['ip' => request()->ip(), 'user_agent' => request()->userAgent()]);

        $message = $result->needsConfirmation()
            ? 'Belum waktunya pulang. Untuk pulang lebih awal, gunakan Pindai QR dan isi alasannya.'
            : $result->title.'. '.$result->message;

        $this->toast($message, $result->ok() ? ($result->tone === 'warning' ? 'warning' : 'success') : 'error');
    }

    public function render()
    {
        $user = auth()->user();
        // Dashboard tidak menggabungkan peran: seksi mengikuti satu peran utama (config hak_akses.urutan_peran_utama).
        $role = $user->primaryRole();
        $data = [
            'user' => $user,
            'myAttendance' => StaffAttendance::where('user_id', $user->id)->whereDate('date', today())->first(),
            'events' => Event::upcoming()->take(5)->get(),
            'qrRequired' => StaffAttendanceService::qrRequired(),
        ];

        // ---- Kehadiran pegawai hari ini (kepsek, tu)
        if (in_array($role, ['kepsek', 'tu'], true)) {
            $data['staffToday'] = app(StaffAttendanceService::class)->todaySummary();
        }

        $todayAttendance = Attendance::whereDate('date', today());
        $activeStudents = Student::active()->count();

        // ---- Statistik umum sekolah (kepsek, admin, tu)
        if (in_array($role, ['kepsek', 'admin', 'tu'], true)) {
            $data['school'] = [
                'students' => $activeStudents,
                'present' => (clone $todayAttendance)->where('status', 'H')->count(),
                'staff' => User::staff()->where('is_active', true)->count(),
                'groups' => ClassGroup::where('is_active', true)->count(),
            ];

            // Tren kehadiran 14 hari
            $trend = Attendance::where('date', '>=', today()->subDays(20))
                ->selectRaw("date, sum(case when status = 'H' then 1 else 0 end) as h, count(*) as t")
                ->groupBy('date')->orderBy('date')->get()->take(-14);
            $data['attendanceChart'] = [
                'type' => 'line',
                'data' => [
                    'labels' => $trend->map(fn ($r) => Carbon::parse($r->date)->translatedFormat('d M'))->values()->all(),
                    'datasets' => [[
                        'label' => 'Kehadiran (%)', 'data' => $trend->map(fn ($r) => $r->t ? round($r->h / $r->t * 100) : 0)->values()->all(),
                        'borderColor' => '#855836', 'backgroundColor' => 'rgba(133,88,54,.12)', 'fill' => true, 'tension' => .4, 'pointRadius' => 3,
                    ]],
                ],
                'options' => ['maintainAspectRatio' => false, 'plugins' => ['legend' => ['display' => false]], 'scales' => ['y' => ['min' => 0, 'max' => 100]]],
            ];

            $data['groupFill'] = ClassGroup::where('is_active', true)->withCount('students')->orderBy('age_min')->get();
        }

        // ---- Kepala sekolah
        if ($role === 'kepsek') {
            $data['queue'] = [
                'ppdb' => PpdbRegistration::whereIn('status', ['verified', 'interview'])->count(),
                'reports' => DevelopmentReport::where('status', 'submitted')->count(),
                'leaves' => StaffLeave::where('status', 'pending')->where('user_id', '!=', $user->id)->count(),
            ];
            $data['finance'] = $this->financeSummary();
        }

        // ---- Tata usaha
        if ($role === 'tu') {
            $data['tu'] = [
                'newRegistrations' => PpdbRegistration::where('status', 'submitted')->count(),
                'readyToConvert' => PpdbRegistration::whereIn('status', ['accepted', 'reenrolled'])->count(),
                'unassigned' => Student::active()->whereNull('class_group_id')->count(),
                'inquiries' => Inquiry::where('status', 'baru')->count(),
            ];
            $data['latestRegistrations'] = PpdbRegistration::latest()->take(5)->get();
        }

        // ---- Bendahara
        if ($role === 'bendahara') {
            $data['finance'] = $this->financeSummary();
            $data['pendingPayments'] = Payment::with('invoice.student')->where('status', 'pending')->latest()->take(5)->get();
            $data['topArrears'] = Invoice::with('student.classGroup')->outstanding()->whereDate('due_date', '<', today())
                ->whereNotNull('student_id')->orderBy('due_date')->take(6)->get();
        }

        // ---- Guru
        if ($role === 'guru') {
            $groups = $user->teachingGroups()->withCount('students')->get();
            $groupIds = $groups->pluck('id');
            $studentIds = Student::active()->whereIn('class_group_id', $groupIds)->pluck('id');

            $data['teacher'] = [
                'groups' => $groups,
                'students' => $studentIds->count(),
                'attendanceDone' => Attendance::whereDate('date', today())->whereIn('student_id', $studentIds)->count(),
                'leaveRequests' => StudentLeaveRequest::where('status', 'pending')->whereIn('student_id', $studentIds)->count(),
                'activitiesThisWeek' => DailyActivity::whereIn('class_group_id', $groupIds)->where('date', '>=', now()->startOfWeek())->count(),
                'observationsThisMonth' => Observation::whereIn('student_id', $studentIds)->where('observed_at', '>=', now()->startOfMonth())->count(),
                'reportsToRevise' => DevelopmentReport::whereIn('student_id', $studentIds)->where('status', 'revision')->count(),
            ];

            // Anak yang belum diobservasi 14 hari terakhir (pengingat)
            $data['needsObservation'] = Student::active()->whereIn('class_group_id', $groupIds)
                ->whereDoesntHave('observations', fn ($q) => $q->where('observed_at', '>=', today()->subDays(14)))
                ->orderBy('name')->take(8)->get();
        }

        // ---- Admin
        if ($role === 'admin') {
            $data['admin'] = [
                'users' => User::count(),
                'inactive' => User::where('is_active', false)->count(),
                'parents' => User::role('wali')->count(),
                'logins' => ActivityLog::where('action', 'login')->whereDate('created_at', today())->count(),
            ];
            $data['recentLogs'] = ActivityLog::with('user')->latest()->take(8)->get();
        }

        return view('livewire.dashboard', $data);
    }

    protected function financeSummary(): array
    {
        $month = now();

        return [
            'income' => CashTransaction::where('type', 'in')->whereYear('date', $month->year)->whereMonth('date', $month->month)->sum('amount'),
            'expense' => CashTransaction::where('type', 'out')->whereYear('date', $month->year)->whereMonth('date', $month->month)->sum('amount'),
            'balance' => (int) CashTransaction::selectRaw("sum(case when type = 'in' then amount else -amount end) as s")->value('s'),
            'arrears' => (int) Invoice::outstanding()->whereDate('due_date', '<', today())->selectRaw('sum(amount - discount - paid_amount) as s')->value('s'),
            'pending' => Payment::where('status', 'pending')->count(),
        ];
    }
}
