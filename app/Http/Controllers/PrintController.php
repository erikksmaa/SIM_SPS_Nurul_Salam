<?php

namespace App\Http\Controllers;

use App\Models\DevelopmentAspect;
use App\Models\DevelopmentReport;
use App\Models\LessonPlan;
use App\Models\Letter;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman siap cetak (gunakan "Simpan sebagai PDF" di dialog cetak browser).
 */
class PrintController extends Controller
{
    /**
     * Kartu QR presensi pegawai ukuran ID card (85,6 × 54 mm), 10 kartu per halaman A4.
     * TU boleh mencetak semua kartu; pegawai lain hanya kartunya sendiri.
     */
    public function staffCards(Request $request)
    {
        $user = $request->user();
        $ids = collect((array) $request->query('pegawai', []))->filter(fn ($id) => is_numeric($id))->map(fn ($id) => (int) $id)->unique();

        if (! Gate::allows('kartu_qr.kelola')) {
            abort_unless($user->isStaff() && $ids->every(fn ($id) => $id === $user->id), 403);
            $ids = collect([$user->id]);
        }

        $staff = User::with(['employee', 'activeQrCard'])->whereIn('id', $ids)->orderBy('name')->get()->filter->activeQrCard;
        abort_if($staff->isEmpty(), 404, 'Belum ada kartu QR aktif untuk dicetak.');

        return view('print.staff-cards', ['staff' => $staff]);
    }

    public function report(Request $request, DevelopmentReport $report)
    {
        $user = $request->user();
        $report->load(['student.classGroup', 'student.guardians', 'academicYear', 'teacher', 'approver']);

        $allowed = match (true) {
            $user->isParent() => $report->status === 'published' && $report->student->isAccessibleBy($user),
            ! $user->can('laporan_perkembangan.lihat') => false,
            $user->isLimitedToTaughtGroups() => (bool) $report->classGroup?->isTaughtBy($user),
            default => true,
        };
        abort_unless($allowed, 403);

        return view('print.report', [
            'report' => $report,
            'aspects' => DevelopmentAspect::ordered(),
        ]);
    }

    public function letter(Request $request, Letter $letter)
    {
        $user = $request->user();
        $letter->load(['student', 'approver']);

        abort_unless($letter->direction === 'out', 404);
        $allowed = $user->can('surat.kelola') || $user->can('surat.setujui')
            || ($user->isParent() && $letter->status === 'issued' && $letter->student?->isAccessibleBy($user));
        abort_unless($allowed, 403);

        return view('print.letter', compact('letter'));
    }

    public function lessonPlan(Request $request, LessonPlan $plan)
    {
        $user = $request->user();
        $plan->load(['classGroup', 'creator', 'reviewer', 'academicYear']);

        $allowed = $plan->is_template
            || $user->can('perencanaan.setujui')
            || (bool) $plan->classGroup?->isTaughtBy($user);
        abort_unless($allowed, 403);

        return view('print.lesson-plan', ['plan' => $plan, 'indicators' => $plan->indicators()]);
    }

    public function receipt(Request $request, Payment $payment)
    {
        $user = $request->user();
        $payment->load(['invoice.student.classGroup', 'invoice.registration', 'invoice.feeType', 'verifier']);

        abort_unless($payment->status === 'verified', 404);
        $allowed = $user->can('tagihan.lihat')
            || ($user->isParent() && $payment->invoice->student?->isAccessibleBy($user));
        abort_unless($allowed, 403);

        return view('print.receipt', compact('payment'));
    }
}
