<?php

namespace App\Livewire\Finance;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Payment;
use App\Services\BillingService;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Pusat verifikasi bendahara: bukti transfer dari wali */
#[Layout('components.layouts.app')]
#[Title('Verifikasi Pembayaran')]
class Payments extends Component
{
    use Toasts, WithDataTable;

    public array $reasons = [];

    public function verify(int $id): void
    {
        $payment = Payment::where('status', 'pending')->findOrFail($id);

        if ($payment->amount > $payment->invoice->remaining) {
            $this->toast('Nominal melebihi sisa tagihan. Tolak lalu minta wali mengunggah ulang.', 'error');

            return;
        }

        app(BillingService::class)->verify($payment);
        $this->toast('Pembayaran diverifikasi. Kuitansi, kas, dan laporan diperbarui.');
    }

    public function reject(int $id): void
    {
        $this->validate(["reasons.$id" => 'required|string|min:5|max:255'], [], ["reasons.$id" => 'alasan penolakan']);
        app(BillingService::class)->reject(Payment::where('status', 'pending')->findOrFail($id), $this->reasons[$id]);
        $this->toast('Bukti pembayaran ditolak dan wali diberi tahu.');
    }

    protected function baseQuery(): Builder
    {
        return Payment::with(['invoice.student.classGroup', 'invoice.registration', 'submitter', 'verifier']);
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['receipt_number', 'invoice.number', 'invoice.student.name', 'invoice.registration.child_name'], 'Nama / nomor tagihan / kuitansi...'),
            Filter::select('status', 'Status', collect(Payment::STATUSES)->map(fn ($status) => $status[0]))->default('pending'),
            Filter::select('metode', 'Metode', ['transfer' => 'Transfer', 'tunai' => 'Tunai'], 'method'),
            Filter::dateRange('tanggal', 'Tanggal bayar', 'paid_at'),
            Filter::numberRange('nominal', 'Nominal', 'amount'),
        ];
    }

    protected function sortable(): array
    {
        return ['created_at' => 'Waktu dikirim', 'paid_at' => 'Tanggal bayar', 'amount' => 'Nominal'];
    }

    public function render()
    {
        return view('livewire.finance.payments', [
            'payments' => $this->rows(),
            'pendingCount' => Payment::where('status', 'pending')->count(),
        ]);
    }
}
