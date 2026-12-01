<?php

namespace App\Livewire\Finance;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\ClassGroup;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use App\Services\BillingService;
use App\Support\Exports\InvoicesCsv;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Tagihan')]
class Invoices extends Component
{
    use Toasts, WithDataTable;

    // Form tagihan baru
    public bool $showForm = false;

    public array $form = [];

    // Form pembayaran langsung
    public bool $showPay = false;

    public ?int $payInvoiceId = null;

    public array $pay = [];

    public function create(): void
    {
        Gate::authorize('tagihan.kelola');
        $this->resetValidation();
        $fee = FeeType::where('is_active', true)->first();
        $this->form = ['target' => 'group', 'class_group_id' => '', 'student_id' => '', 'fee_type_id' => $fee?->id, 'title' => $fee?->name ?? '',
            'period' => '', 'amount' => $fee?->default_amount ?? 0, 'discount' => 0, 'due_date' => today()->addDays(14)->toDateString(), 'note' => ''];
        $this->showForm = true;
    }

    public function updatedFormFeeTypeId($value): void
    {
        if ($fee = FeeType::find($value)) {
            $this->form['title'] = $fee->is_monthly ? $fee->name.' '.now()->translatedFormat('F Y') : $fee->name;
            $this->form['amount'] = $fee->default_amount;
            $this->form['period'] = $fee->is_monthly ? now()->format('Y-m') : '';
        }
    }

    public function save(): void
    {
        Gate::authorize('tagihan.kelola');
        $this->validate([
            'form.target' => 'required|in:all,group,student',
            'form.class_group_id' => 'required_if:form.target,group|nullable|exists:class_groups,id',
            'form.student_id' => 'required_if:form.target,student|nullable|exists:students,id',
            'form.fee_type_id' => 'required|exists:fee_types,id',
            'form.title' => 'required|string|max:150',
            'form.period' => 'nullable|date_format:Y-m',
            'form.amount' => 'required|integer|min:1000',
            'form.discount' => 'nullable|integer|min:0|lte:form.amount',
            'form.due_date' => 'nullable|date',
        ], [], ['form.class_group_id' => 'kelompok', 'form.student_id' => 'anak', 'form.amount' => 'nominal', 'form.discount' => 'potongan']);

        $ids = match ($this->form['target']) {
            'all' => Student::active()->pluck('id'),
            'group' => Student::active()->where('class_group_id', $this->form['class_group_id'])->pluck('id'),
            'student' => collect([(int) $this->form['student_id']]),
        };

        $count = app(BillingService::class)->bulkCreate($ids, FeeType::find($this->form['fee_type_id']), [
            'title' => $this->form['title'], 'period' => $this->form['period'] ?: null, 'amount' => (int) $this->form['amount'],
            'discount' => (int) $this->form['discount'], 'due_date' => $this->form['due_date'] ?: null, 'note' => $this->form['note'] ?: null,
        ]);

        $this->showForm = false;
        $skipped = $ids->count() - $count;
        $this->toast("{$count} tagihan diterbitkan.".($skipped ? " {$skipped} dilewati karena sudah ada untuk periode yang sama." : ''));
    }

    public function openPay(int $id): void
    {
        Gate::authorize('tagihan.kelola');
        $inv = Invoice::findOrFail($id);
        $this->resetValidation();
        $this->payInvoiceId = $id;
        $this->pay = ['amount' => $inv->remaining, 'method' => 'tunai', 'paid_at' => today()->toDateString(), 'note' => ''];
        $this->showPay = true;
    }

    public function recordPayment(): void
    {
        Gate::authorize('tagihan.kelola');
        $inv = Invoice::findOrFail($this->payInvoiceId);
        $this->validate([
            'pay.amount' => 'required|integer|min:1000|max:'.$inv->remaining,
            'pay.method' => 'required|in:tunai,transfer',
            'pay.paid_at' => 'required|date|before_or_equal:today',
        ], [], ['pay.amount' => 'jumlah bayar']);

        $payment = app(BillingService::class)->recordPayment($inv, (int) $this->pay['amount'], $this->pay['method'], $this->pay['paid_at'], $this->pay['note'] ?: null);
        $this->showPay = false;
        $this->toast('Pembayaran dicatat. Kuitansi '.$payment->receipt_number.' terbit.');
        $this->dispatch('open-receipt', url: route('finance.receipt', $payment));
    }

    public function cancel(int $id): void
    {
        Gate::authorize('tagihan.kelola');
        $inv = Invoice::findOrFail($id);
        abort_if($inv->paid_amount > 0, 422, 'Tagihan yang sudah dibayar tidak bisa dibatalkan.');
        $inv->update(['status' => 'cancelled']);
        $this->toast('Tagihan dibatalkan.');
    }

    protected function baseQuery(): Builder
    {
        return Invoice::with(InvoicesCsv::WITH);
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['number', 'title', 'student.name', 'registration.child_name'], 'Nama / nomor tagihan...'),
            Filter::select('status', 'Status', ['outstanding' => 'Belum lunas', 'overdue' => 'Lewat jatuh tempo', 'paid' => 'Lunas', 'cancelled' => 'Dibatalkan'],
                fn (Builder $q, string $status) => match ($status) {
                    'outstanding' => $q->outstanding(),
                    'overdue' => $q->outstanding()->whereDate('due_date', '<', today()),
                    default => $q->where('status', $status),
                })->default('outstanding'),
            Filter::relation('jenis', 'Jenis biaya', 'fee_type_id', fn () => FeeType::orderBy('name')->pluck('name', 'id')),
            Filter::select('kelompok', 'Kelompok', fn () => ClassGroup::where('is_active', true)->orderBy('age_min')->pluck('name', 'id'),
                fn (Builder $q, string $group) => $q->whereHas('student', fn ($s) => $s->where('class_group_id', $group))),
            Filter::dateRange('jatuh_tempo', 'Jatuh tempo', 'due_date'),
            Filter::numberRange('nominal', 'Nominal', 'amount'),
        ];
    }

    protected function sortable(): array
    {
        return ['created_at' => 'Terbaru dibuat', 'due_date' => 'Jatuh tempo', 'amount' => 'Nominal', 'number' => 'Nomor'];
    }

    protected function csvExport(): ?array
    {
        return [
            'name' => 'tagihan',
            'permission' => 'tagihan.ekspor',
            'headers' => InvoicesCsv::headers(),
            'rows' => fn () => $this->tableQuery()->lazy()->map(InvoicesCsv::row(...)),
        ];
    }

    public function render()
    {
        $invoices = $this->rows();

        $outstanding = Invoice::outstanding();

        return view('livewire.finance.invoices', [
            'invoices' => $invoices,
            'feeTypes' => FeeType::where('is_active', true)->pluck('name', 'id'),
            'groups' => ClassGroup::where('is_active', true)->pluck('name', 'id'),
            'students' => Student::active()->orderBy('name')->pluck('name', 'id'),
            'totals' => [
                'outstanding' => (clone $outstanding)->selectRaw('sum(amount - discount - paid_amount) as t')->value('t') ?? 0,
                'overdue' => (clone $outstanding)->whereDate('due_date', '<', today())->count(),
                'paidThisMonth' => Payment::where('status', 'verified')->whereMonth('paid_at', now()->month)->whereYear('paid_at', now()->year)->sum('amount'),
            ],
            'canManage' => auth()->user()->can('tagihan.kelola'),
        ]);
    }
}
