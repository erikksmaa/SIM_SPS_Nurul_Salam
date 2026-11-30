<?php

namespace App\Livewire\Finance;

use App\Livewire\Concerns\Toasts;
use App\Models\ClassGroup;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\Student;
use App\Services\BillingService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Tagihan')]
class Invoices extends Component
{
    use Toasts, WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'outstanding')]
    public string $status = 'outstanding';

    #[Url(as: 'jenis', except: '')]
    public string $feeType = '';

    // Form tagihan baru
    public bool $showForm = false;
    public array $form = [];

    // Form pembayaran langsung
    public bool $showPay = false;
    public ?int $payInvoiceId = null;
    public array $pay = [];

    public function updated($prop): void
    {
        if (in_array($prop, ['search', 'status', 'feeType'])) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        Gate::authorize('kelola-keuangan');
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
        Gate::authorize('kelola-keuangan');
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
        Gate::authorize('kelola-keuangan');
        $inv = Invoice::findOrFail($id);
        $this->resetValidation();
        $this->payInvoiceId = $id;
        $this->pay = ['amount' => $inv->remaining, 'method' => 'tunai', 'paid_at' => today()->toDateString(), 'note' => ''];
        $this->showPay = true;
    }

    public function recordPayment(): void
    {
        Gate::authorize('kelola-keuangan');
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
        Gate::authorize('kelola-keuangan');
        $inv = Invoice::findOrFail($id);
        abort_if($inv->paid_amount > 0, 422, 'Tagihan yang sudah dibayar tidak bisa dibatalkan.');
        $inv->update(['status' => 'cancelled']);
        $this->toast('Tagihan dibatalkan.');
    }

    public function render()
    {
        $invoices = Invoice::with(['student.classGroup', 'registration', 'feeType'])
            ->when($this->search, fn ($q) => $q->where(fn ($q) => $q->where('number', 'like', "%{$this->search}%")
                ->orWhereHas('student', fn ($s) => $s->where('name', 'like', "%{$this->search}%"))
                ->orWhereHas('registration', fn ($s) => $s->where('child_name', 'like', "%{$this->search}%"))))
            ->when($this->status === 'outstanding', fn ($q) => $q->outstanding())
            ->when($this->status === 'overdue', fn ($q) => $q->outstanding()->whereDate('due_date', '<', today()))
            ->when(in_array($this->status, ['paid', 'cancelled']), fn ($q) => $q->where('status', $this->status))
            ->when($this->feeType, fn ($q) => $q->where('fee_type_id', $this->feeType))
            ->latest()->paginate(20);

        $outstanding = Invoice::outstanding();

        return view('livewire.finance.invoices', [
            'invoices' => $invoices,
            'feeTypes' => FeeType::where('is_active', true)->pluck('name', 'id'),
            'groups' => ClassGroup::where('is_active', true)->pluck('name', 'id'),
            'students' => Student::active()->orderBy('name')->pluck('name', 'id'),
            'totals' => [
                'outstanding' => (clone $outstanding)->selectRaw('sum(amount - discount - paid_amount) as t')->value('t') ?? 0,
                'overdue' => (clone $outstanding)->whereDate('due_date', '<', today())->count(),
                'paidThisMonth' => \App\Models\Payment::where('status', 'verified')->whereMonth('paid_at', now()->month)->whereYear('paid_at', now()->year)->sum('amount'),
            ],
            'canManage' => auth()->user()->can('kelola-keuangan'),
        ]);
    }
}
