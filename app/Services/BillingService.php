<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\CashTransaction;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use App\Support\Notifier;
use App\Support\Numbering;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Alur keuangan: Tagihan → Pembayaran → Verifikasi bendahara → Kuitansi, kas & laporan diperbarui
 */
class BillingService
{
    /** Buat tagihan massal untuk sekumpulan anak. Mengembalikan jumlah tagihan yang dibuat. */
    public function bulkCreate(iterable $studentIds, FeeType $feeType, array $data): int
    {
        $count = 0;

        DB::transaction(function () use ($studentIds, $feeType, $data, &$count) {
            foreach ($studentIds as $studentId) {
                // Cegah tagihan ganda untuk jenis biaya + periode yang sama
                if (! empty($data['period']) && Invoice::where('student_id', $studentId)
                    ->where('fee_type_id', $feeType->id)->where('period', $data['period'])
                    ->where('status', '!=', 'cancelled')->exists()) {
                    continue;
                }

                Invoice::create([
                    'number' => Numbering::invoice(),
                    'student_id' => $studentId,
                    'fee_type_id' => $feeType->id,
                    'title' => $data['title'],
                    'period' => $data['period'] ?? null,
                    'amount' => $data['amount'],
                    'discount' => $data['discount'] ?? 0,
                    'due_date' => $data['due_date'] ?? null,
                    'note' => $data['note'] ?? null,
                    'created_by' => auth()->id(),
                ]);
                $count++;
            }
        });

        return $count;
    }

    /** Tagihan SPP bulanan otomatis (dijalankan scheduler tiap tanggal 1) */
    public function generateMonthly(?string $period = null): int
    {
        $period ??= now()->format('Y-m');
        $feeType = FeeType::where('code', 'SPP')->where('is_active', true)->first();

        if (! $feeType) {
            return 0;
        }

        $month = Carbon::createFromFormat('Y-m-d', $period.'-01');
        $label = $month->translatedFormat('F Y');

        return $this->bulkCreate(
            Student::active()->pluck('id'),
            $feeType,
            [
                'title' => 'SPP '.$label,
                'period' => $period,
                'amount' => $feeType->default_amount,
                'due_date' => $month->copy()->day((int) setting('spp_due_day', 10)),
            ]
        );
    }

    /** Bendahara mencatat pembayaran langsung (tunai) — otomatis terverifikasi */
    public function recordPayment(Invoice $invoice, int $amount, string $method, string $paidAt, ?string $note = null): Payment
    {
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'amount' => $amount,
            'method' => $method,
            'paid_at' => $paidAt,
            'note' => $note,
            'status' => 'pending',
            'submitted_by' => auth()->id(),
        ]);

        $this->verify($payment);

        return $payment->fresh();
    }

    public function verify(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $payment->update([
                'status' => 'verified',
                'receipt_number' => $payment->receipt_number ?? Numbering::receipt(),
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);

            $invoice = $payment->invoice;
            $invoice->recalculate();

            CashTransaction::create([
                'date' => $payment->paid_at,
                'type' => 'in',
                'category' => 'Pembayaran Siswa',
                'account' => $payment->method === 'transfer' ? 'Rekening Bank' : 'Kas Tunai',
                'amount' => $payment->amount,
                'description' => $invoice->title.' — '.$invoice->payer_name.' ('.$payment->receipt_number.')',
                'payment_id' => $payment->id,
                'created_by' => auth()->id(),
            ]);

            // Daftar ulang lunas → status PPDB diperbarui agar TU bisa mengaktifkan anak
            if ($invoice->status === 'paid' && $invoice->registration && $invoice->feeType->code === 'DAFTAR_ULANG'
                && $invoice->registration->status === 'accepted') {
                $invoice->registration->update(['status' => 'reenrolled']);
                Notifier::roles(['tu'], 'Daftar ulang lunas',
                    $invoice->registration->child_name.' siap diaktifkan menjadi peserta didik.',
                    route('ppdb.registrations.show', $invoice->registration), 'user-check');
            }
        });

        ActivityLog::record('verified', $payment);

        if ($payment->submitter && $payment->submitter->isParent()) {
            Notifier::users([$payment->submitter], 'Pembayaran terverifikasi',
                'Pembayaran '.rupiah($payment->amount).' untuk '.$payment->invoice->title.' telah diterima.',
                route('parent.bills'), 'badge-check');
        }
    }

    public function reject(Payment $payment, string $reason): void
    {
        $payment->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        ActivityLog::record('rejected', $payment);

        if ($payment->submitter) {
            Notifier::users([$payment->submitter], 'Bukti pembayaran ditolak',
                'Alasan: '.$reason, route('parent.bills'), 'circle-x');
        }
    }
}
