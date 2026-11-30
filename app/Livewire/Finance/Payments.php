<?php

namespace App\Livewire\Finance;

use App\Livewire\Concerns\Toasts;
use App\Models\Payment;
use App\Services\BillingService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Pusat verifikasi bendahara: bukti transfer dari wali */
#[Layout('components.layouts.app')]
#[Title('Verifikasi Pembayaran')]
class Payments extends Component
{
    use Toasts, WithPagination;

    #[Url(except: 'pending')]
    public string $status = 'pending';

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

    public function render()
    {
        return view('livewire.finance.payments', [
            'payments' => Payment::with(['invoice.student.classGroup', 'invoice.registration', 'submitter', 'verifier'])
                ->when($this->status, fn ($q) => $q->where('status', $this->status))
                ->latest()->paginate(15),
            'pendingCount' => Payment::where('status', 'pending')->count(),
        ]);
    }
}
