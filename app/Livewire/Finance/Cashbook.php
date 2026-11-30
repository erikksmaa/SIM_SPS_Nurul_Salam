<?php

namespace App\Livewire\Finance;

use App\Livewire\Concerns\Toasts;
use App\Models\CashTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Buku kas: pemasukan & pengeluaran, saldo berjalan, grafik 6 bulan */
#[Layout('components.layouts.app')]
#[Title('Kas & Transaksi')]
class Cashbook extends Component
{
    use Toasts, WithFileUploads;

    #[Url(as: 'bulan')]
    public string $month = '';

    public bool $showForm = false;

    public array $form = [];

    public $proof;

    public function mount(): void
    {
        $this->month = $this->month ?: now()->format('Y-m');
    }

    public function create(string $type = 'out'): void
    {
        Gate::authorize('kelola-keuangan');
        $this->resetValidation();
        $this->proof = null;
        $this->form = ['type' => $type, 'date' => today()->toDateString(), 'category' => '', 'account' => 'Kas Tunai', 'amount' => '', 'description' => ''];
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('kelola-keuangan');
        $data = $this->validate([
            'form.type' => 'required|in:in,out',
            'form.date' => 'required|date|before_or_equal:today',
            'form.category' => 'required|string|max:60',
            'form.account' => 'required|string|max:40',
            'form.amount' => 'required|integer|min:100',
            'form.description' => 'required|string|max:255',
            'proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ], [], ['form.amount' => 'nominal', 'form.description' => 'keterangan', 'form.category' => 'kategori'])['form'];

        // Periode yang sudah ditutup tidak bisa ditambah transaksi
        if (setting('closed_until') && $data['date'] <= setting('closed_until')) {
            $this->addError('form.date', 'Pembukuan sampai '.tanggal(setting('closed_until')).' sudah ditutup.');

            return;
        }

        CashTransaction::create($data + [
            'proof_path' => $this->proof?->store('cash-proofs', 'local'),
            'created_by' => auth()->id(),
        ]);

        $this->showForm = false;
        $this->toast('Transaksi dicatat.');
    }

    public function closeMonth(): void
    {
        Gate::authorize('kelola-keuangan');
        $end = Carbon::createFromFormat('Y-m-d', $this->month.'-01')->endOfMonth()->toDateString();
        \App\Models\Setting::put(['closed_until' => $end]);
        \App\Models\ActivityLog::record('approved', null, ['closed_until' => $end], 'Menutup pembukuan sampai '.tanggal($end));
        $this->toast('Pembukuan '.tanggal($end, 'F Y').' ditutup.');
    }

    public function render()
    {
        $start = Carbon::createFromFormat('Y-m-d', $this->month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $opening = (int) CashTransaction::where('date', '<', $start)->selectRaw("sum(case when type = 'in' then amount else -amount end) as s")->value('s');
        $transactions = CashTransaction::with('creator')->whereBetween('date', [$start, $end])->orderBy('date')->orderBy('id')->get();

        $running = $opening;
        $transactions->each(function ($t) use (&$running) {
            $running += $t->type === 'in' ? $t->amount : -$t->amount;
            $t->balance = $running;
        });

        // Grafik 6 bulan terakhir
        $months = collect(range(5, 0))->map(fn ($i) => $start->copy()->subMonths($i));
        $series = $months->map(fn ($m) => CashTransaction::whereYear('date', $m->year)->whereMonth('date', $m->month)
            ->selectRaw("sum(case when type='in' then amount else 0 end) as i, sum(case when type='out' then amount else 0 end) as o")->first());

        return view('livewire.finance.cashbook', [
            'transactions' => $transactions->reverse(),
            'opening' => $opening,
            'income' => $transactions->where('type', 'in')->sum('amount'),
            'expense' => $transactions->where('type', 'out')->sum('amount'),
            'closing' => $running,
            'byCategory' => $transactions->where('type', 'out')->groupBy('category')->map->sum('amount')->sortDesc(),
            'chart' => [
                'type' => 'bar',
                'data' => [
                    'labels' => $months->map(fn ($m) => $m->translatedFormat('M Y'))->all(),
                    'datasets' => [
                        ['label' => 'Pemasukan', 'data' => $series->map(fn ($s) => (int) $s->i)->all(), 'backgroundColor' => '#2f8068', 'borderRadius' => 6],
                        ['label' => 'Pengeluaran', 'data' => $series->map(fn ($s) => (int) $s->o)->all(), 'backgroundColor' => '#f5b52e', 'borderRadius' => 6],
                    ],
                ],
                'options' => ['maintainAspectRatio' => false, 'plugins' => ['legend' => ['position' => 'bottom']]],
            ],
            'closedUntil' => setting('closed_until'),
            'canManage' => auth()->user()->can('kelola-keuangan'),
        ]);
    }
}
