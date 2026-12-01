<?php

namespace App\Livewire\Finance;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\ActivityLog;
use App\Models\CashTransaction;
use App\Models\Setting;
use App\Services\MediaService;
use App\Support\Exports\CashCsv;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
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
    use Toasts, WithDataTable, WithFileUploads;

    #[Url(as: 'bulan')]
    public string $month = '';

    public bool $showForm = false;

    public array $form = [];

    public $proof;

    public function mount(): void
    {
        $this->month = $this->month ?: now()->format('Y-m');
    }

    public function updatedMonth(): void
    {
        $this->resetPage();
    }

    /** Awal bulan periode yang dipilih (nilai URL tidak valid → bulan ini). */
    protected function periodStart(): Carbon
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month)
            ? Carbon::createFromFormat('!Y-m', $this->month)->startOfMonth()
            : now()->startOfMonth();
    }

    /** Transaksi pada bulan yang dipilih; filter tabel berlaku di dalam bulan itu. */
    protected function baseQuery(): Builder
    {
        $start = $this->periodStart();

        return CashTransaction::with('creator')->whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()]);
    }

    protected function filters(): array
    {
        $categories = array_unique([...CashTransaction::CATEGORIES_IN, ...CashTransaction::CATEGORIES_OUT]);

        return [
            Filter::search('cari', ['description'], 'Cari keterangan...'),
            Filter::select('jenis', 'Jenis', ['in' => 'Pemasukan', 'out' => 'Pengeluaran'], 'type'),
            Filter::select('kategori', 'Kategori', array_combine($categories, $categories), 'category'),
            Filter::select('akun', 'Akun', ['Kas Tunai' => 'Kas Tunai', 'Rekening Bank' => 'Rekening Bank'], 'account'),
            Filter::numberRange('nominal', 'Nominal', 'amount'),
        ];
    }

    protected function sortable(): array
    {
        return ['date' => 'Tanggal', 'amount' => 'Nominal'];
    }

    /** Buku kas dibaca dari tanggal awal ke akhir agar saldo berjalan masuk akal. */
    protected function defaultSort(): array
    {
        return ['date', 'asc'];
    }

    protected function csvExport(): ?array
    {
        return [
            'name' => 'kas',
            'permission' => 'kas.ekspor',
            'headers' => CashCsv::headers(),
            'rows' => fn () => $this->tableQuery()->lazy()->map(CashCsv::row(...)),
        ];
    }

    public function create(string $type = 'out'): void
    {
        Gate::authorize('kas.kelola');
        $this->resetValidation();
        $this->proof = null;
        $this->form = ['type' => $type, 'date' => today()->toDateString(), 'category' => '', 'account' => 'Kas Tunai', 'amount' => '', 'description' => ''];
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('kas.kelola');
        $data = $this->validate([
            'form.type' => 'required|in:in,out',
            'form.date' => 'required|date|before_or_equal:today',
            'form.category' => 'required|string|max:60',
            'form.account' => 'required|string|max:40',
            'form.amount' => 'required|integer|min:100',
            'form.description' => 'required|string|max:255',
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048', MediaService::rule()],
        ], [], ['form.amount' => 'nominal', 'form.description' => 'keterangan', 'form.category' => 'kategori'])['form'];

        // Periode yang sudah ditutup tidak bisa ditambah transaksi
        if (setting('closed_until') && $data['date'] <= setting('closed_until')) {
            $this->addError('form.date', 'Pembukuan sampai '.tanggal(setting('closed_until')).' sudah ditutup.');

            return;
        }

        CashTransaction::create($data + [
            'proof_path' => $this->proof ? app(MediaService::class)->store($this->proof, 'cash-proofs', 'local', 'document', 'proof') : null,
            'created_by' => auth()->id(),
        ]);

        $this->showForm = false;
        $this->toast('Transaksi dicatat.');
    }

    public function closeMonth(): void
    {
        Gate::authorize('kas.kelola');
        $end = $this->periodStart()->endOfMonth()->toDateString();
        Setting::put(['closed_until' => $end]);
        ActivityLog::record('approved', null, ['closed_until' => $end], 'Menutup pembukuan sampai '.tanggal($end));
        $this->toast('Pembukuan '.tanggal($end, 'F Y').' ditutup.');
    }

    public function render()
    {
        $start = $this->periodStart();
        $this->month = $start->format('Y-m');

        $opening = (int) CashTransaction::where('date', '<', $start)->selectRaw("sum(case when type = 'in' then amount else -amount end) as s")->value('s');
        $transactions = $this->baseQuery()->orderBy('date')->orderBy('id')->get();

        // Saldo berjalan dihitung dari seluruh transaksi bulan ini (urut tanggal), lalu ditempel ke baris tabel
        $running = $opening;
        $balances = $transactions->mapWithKeys(function ($t) use (&$running) {
            $running += $t->type === 'in' ? $t->amount : -$t->amount;

            return [$t->id => $running];
        });
        $rows = $this->rows();
        $rows->getCollection()->each(fn ($t) => $t->balance = $balances[$t->id] ?? null);

        // Grafik 6 bulan terakhir
        $months = collect(range(5, 0))->map(fn ($i) => $start->copy()->subMonths($i));
        $series = $months->map(fn ($m) => CashTransaction::whereYear('date', $m->year)->whereMonth('date', $m->month)
            ->selectRaw("sum(case when type='in' then amount else 0 end) as i, sum(case when type='out' then amount else 0 end) as o")->first());

        return view('livewire.finance.cashbook', [
            'transactions' => $rows,
            'showBalance' => $this->activeSort() === ['date', 'asc'] && collect($this->filterDefinitions())->every(fn (Filter $f) => ! $f->isActive($this->filter)),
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
                        ['label' => 'Pemasukan', 'data' => $series->map(fn ($s) => (int) $s->i)->all(), 'backgroundColor' => '#855836', 'borderRadius' => 6],
                        ['label' => 'Pengeluaran', 'data' => $series->map(fn ($s) => (int) $s->o)->all(), 'backgroundColor' => '#f5b52e', 'borderRadius' => 6],
                    ],
                ],
                'options' => ['maintainAspectRatio' => false, 'plugins' => ['legend' => ['position' => 'bottom']]],
            ],
            'closedUntil' => setting('closed_until'),
            'canManage' => auth()->user()->can('kas.kelola'),
        ]);
    }
}
