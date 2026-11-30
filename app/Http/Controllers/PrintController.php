<?php

namespace App\Http\Controllers;

use App\Models\DevelopmentAspect;
use App\Models\DevelopmentReport;
use App\Models\LessonPlan;
use App\Models\Letter;
use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * Halaman siap cetak (gunakan "Simpan sebagai PDF" di dialog cetak browser).
 */
class PrintController extends Controller
{
    public function report(Request $request, DevelopmentReport $report)
    {
        $user = $request->user();
        $report->load(['student.classGroup', 'student.guardians', 'academicYear', 'teacher', 'approver']);

        $allowed = match (true) {
            $user->hasRole('kepsek', 'tu') => true,
            $user->hasRole('guru') => (bool) $report->classGroup?->isTaughtBy($user),
            $user->isParent() => $report->status === 'published' && $report->student->isAccessibleBy($user),
            default => false,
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
        $allowed = $user->hasRole('tu', 'kepsek')
            || ($user->isParent() && $letter->status === 'issued' && $letter->student?->isAccessibleBy($user));
        abort_unless($allowed, 403);

        return view('print.letter', compact('letter'));
    }

    public function lessonPlan(Request $request, LessonPlan $plan)
    {
        $user = $request->user();
        $plan->load(['classGroup', 'creator', 'reviewer', 'academicYear']);

        $allowed = $plan->is_template
            || $user->hasRole('kepsek')
            || ($user->hasRole('guru') && (bool) $plan->classGroup?->isTaughtBy($user));
        abort_unless($allowed, 403);

        return view('print.lesson-plan', ['plan' => $plan, 'indicators' => $plan->indicators()]);
    }

    public function receipt(Request $request, Payment $payment)
    {
        $user = $request->user();
        $payment->load(['invoice.student.classGroup', 'invoice.registration', 'invoice.feeType', 'verifier']);

        abort_unless($payment->status === 'verified', 404);
        $allowed = $user->hasRole('bendahara', 'kepsek', 'tu')
            || ($user->isParent() && $payment->invoice->student?->isAccessibleBy($user));
        abort_unless($allowed, 403);

        return view('print.receipt', compact('payment'));
    }
}
