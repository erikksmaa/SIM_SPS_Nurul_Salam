<?php

namespace App\Livewire\Portal;

use App\Livewire\Concerns\InteractsWithChild;
use App\Livewire\Concerns\Toasts;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\MediaService;
use App\Support\Notifier;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Tagihan, unggah bukti transfer, dan kuitansi */
#[Layout('components.layouts.app')]
#[Title('Tagihan & Pembayaran')]
class Bills extends Component
{
    use InteractsWithChild, Toasts, WithFileUploads;

    public bool $showPay = false;

    public ?int $invoiceId = null;

    public array $form = [];

    public $proof;

    public function openPay(int $id): void
    {
        $invoice = $this->ownInvoice($id);
        $this->resetValidation();
        $this->invoiceId = $id;
        $this->proof = null;
        $this->form = ['amount' => $invoice->remaining, 'paid_at' => today()->toDateString(), 'note' => ''];
        $this->showPay = true;
    }

    protected function ownInvoice(int $id): Invoice
    {
        $ids = auth()->user()->children()->pluck('id');

        return Invoice::whereIn('student_id', $ids)->outstanding()->findOrFail($id);
    }

    public function submit(): void
    {
        $invoice = $this->ownInvoice($this->invoiceId);

        $this->validate([
            'form.amount' => 'required|integer|min:1000|max:'.$invoice->remaining,
            'form.paid_at' => 'required|date|before_or_equal:today',
            'form.note' => 'nullable|string|max:255',
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048', MediaService::rule()],
        ], [], ['form.amount' => 'jumlah transfer', 'proof' => 'bukti transfer']);

        Payment::create([
            'invoice_id' => $invoice->id,
            'amount' => (int) $this->form['amount'],
            'method' => 'transfer',
            'paid_at' => $this->form['paid_at'],
            'note' => $this->form['note'] ?: null,
            'proof_path' => app(MediaService::class)->store($this->proof, 'payment-proofs', 'local', 'document', 'proof'),
            'status' => 'pending',
            'submitted_by' => auth()->id(),
        ]);

        Notifier::roles(['bendahara'], 'Bukti transfer baru', $invoice->payer_name.' · '.$invoice->title.' · '.rupiah($this->form['amount']), route('finance.payments'), 'badge-check');

        $this->showPay = false;
        $this->toast('Bukti transfer terkirim. Kuitansi terbit setelah diverifikasi bendahara.');
    }

    public function render()
    {
        $children = $this->children();

        $invoices = Invoice::with(['student', 'payments'])->whereIn('student_id', $children->pluck('id'))
            ->where('status', '!=', 'cancelled')->latest()->get();

        return view('livewire.portal.bills', [
            'outstanding' => $invoices->whereIn('status', ['unpaid', 'partial']),
            'paid' => $invoices->where('status', 'paid')->take(20),
            'payments' => Payment::with('invoice.student')->whereIn('invoice_id', $invoices->pluck('id'))->latest()->take(20)->get(),
        ]);
    }
}
