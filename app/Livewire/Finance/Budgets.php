<?php

namespace App\Livewire\Finance;

use App\Livewire\Concerns\Toasts;
use App\Models\ActivityLog;
use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\CashTransaction;
use App\Support\Notifier;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** RAPBS: susun rencana per pos, sahkan oleh kepala sekolah, pantau realisasi dari buku kas */
#[Layout('components.layouts.app')]
#[Title('Rencana & Realisasi Anggaran')]
class Budgets extends Component
{
    use Toasts;

    #[Url(as: 'anggaran')]
    public ?int $budgetId = null;

    public bool $showBudgetForm = false;

    public bool $showItemForm = false;

    public array $budgetForm = [];

    public array $itemForm = [];

    public ?int $editingItemId = null;

    public function mount(): void
    {
        $this->budgetId ??= Budget::latest('period_start')->value('id');
    }

    protected function budget(): ?Budget
    {
        return $this->budgetId ? Budget::with(['items', 'approver', 'creator'])->find($this->budgetId) : null;
    }

    public function createBudget(): void
    {
        Gate::authorize('anggaran.kelola');
        $this->resetValidation();
        // Tahun anggaran mengikuti tahun ajaran: 1 Juli – 30 Juni
        $start = today()->month >= 7 ? today()->setDate(today()->year, 7, 1) : today()->setDate(today()->year - 1, 7, 1);
        $this->budgetForm = [
            'name' => 'RAPBS '.$start->year.'/'.($start->year + 1),
            'period_start' => $start->toDateString(),
            'period_end' => $start->copy()->addYear()->subDay()->toDateString(),
            'copy_from' => $this->budgetId,
        ];
        $this->showBudgetForm = true;
    }

    public function saveBudget(): void
    {
        Gate::authorize('anggaran.kelola');
        $data = $this->validate([
            'budgetForm.name' => 'required|string|max:255',
            'budgetForm.period_start' => 'required|date',
            'budgetForm.period_end' => 'required|date|after:budgetForm.period_start',
            'budgetForm.copy_from' => 'nullable|exists:budgets,id',
        ], [], ['budgetForm.name' => 'nama anggaran', 'budgetForm.period_end' => 'akhir periode'])['budgetForm'];

        $budget = Budget::create(collect($data)->except('copy_from')->all() + ['status' => 'draft', 'created_by' => auth()->id()]);

        // Salin pos dari anggaran sebelumnya sebagai titik awal
        if (! empty($data['copy_from'])) {
            foreach (BudgetItem::where('budget_id', $data['copy_from'])->get() as $item) {
                $budget->items()->create($item->only(['type', 'category', 'description', 'amount']));
            }
        }

        $this->budgetId = $budget->id;
        $this->showBudgetForm = false;
        $this->toast('Anggaran dibuat.');
    }

    public function createItem(string $type = 'out'): void
    {
        Gate::authorize('anggaran.kelola');
        $this->ensureDraft();
        $this->resetValidation();
        $this->editingItemId = null;
        $this->itemForm = ['type' => $type, 'category' => '', 'description' => '', 'amount' => ''];
        $this->showItemForm = true;
    }

    public function editItem(int $id): void
    {
        Gate::authorize('anggaran.kelola');
        $this->ensureDraft();
        $item = BudgetItem::where('budget_id', $this->budgetId)->findOrFail($id);
        $this->resetValidation();
        $this->editingItemId = $item->id;
        $this->itemForm = $item->only(['type', 'category', 'description', 'amount']);
        $this->showItemForm = true;
    }

    public function saveItem(): void
    {
        Gate::authorize('anggaran.kelola');
        $this->ensureDraft();
        $categories = ($this->itemForm['type'] ?? 'out') === 'in' ? CashTransaction::CATEGORIES_IN : CashTransaction::CATEGORIES_OUT;

        $data = $this->validate([
            'itemForm.type' => 'required|in:in,out',
            'itemForm.category' => ['required', Rule::in($categories)],
            'itemForm.description' => 'required|string|max:255',
            'itemForm.amount' => 'required|integer|min:1000',
        ], [], ['itemForm.category' => 'kategori', 'itemForm.description' => 'uraian', 'itemForm.amount' => 'nominal'])['itemForm'];

        $this->editingItemId
            ? BudgetItem::where('budget_id', $this->budgetId)->findOrFail($this->editingItemId)->update($data)
            : BudgetItem::create($data + ['budget_id' => $this->budgetId]);

        $this->showItemForm = false;
        $this->toast('Pos anggaran disimpan.');
    }

    public function deleteItem(int $id): void
    {
        Gate::authorize('anggaran.kelola');
        $this->ensureDraft();
        BudgetItem::where('budget_id', $this->budgetId)->findOrFail($id)->delete();
        $this->showItemForm = false;
        $this->toast('Pos anggaran dihapus.');
    }

    public function submit(): void
    {
        Gate::authorize('anggaran.kelola');
        $budget = $this->ensureDraft();
        abort_if($budget->items->isEmpty(), 422, 'Tambahkan pos anggaran terlebih dahulu.');

        $budget->update(['status' => 'submitted']);
        Notifier::roles(['kepsek'], 'RAPBS menunggu pengesahan', $budget->name.' · belanja '.rupiah($budget->items->where('type', 'out')->sum('amount')), route('finance.budgets', ['anggaran' => $budget->id]), 'scale');
        $this->toast('Anggaran diajukan ke kepala sekolah.');
    }

    public function decide(string $decision): void
    {
        Gate::authorize('anggaran.setujui');
        $budget = $this->budget();
        abort_unless($budget && $budget->status === 'submitted' && in_array($decision, ['approved', 'draft'], true), 422);
        abort_if($budget->created_by === auth()->id(), 403, 'Pengaju tidak dapat mengesahkan anggarannya sendiri.');

        $budget->update($decision === 'approved'
            ? ['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]
            : ['status' => 'draft']);

        ActivityLog::record($decision === 'approved' ? 'approved' : 'rejected', $budget);
        Notifier::users([$budget->creator], $decision === 'approved' ? 'RAPBS disahkan' : 'RAPBS dikembalikan', $budget->name, route('finance.budgets', ['anggaran' => $budget->id]), 'scale');
        $this->toast($decision === 'approved' ? 'Anggaran disahkan.' : 'Anggaran dikembalikan ke bendahara.');
    }

    protected function ensureDraft(): Budget
    {
        $budget = $this->budget();
        abort_unless($budget && $budget->status === 'draft', 422, 'Anggaran yang diajukan atau disahkan tidak dapat diubah.');

        return $budget;
    }

    public function render()
    {
        $budget = $this->budget();
        $rows = $budget?->realization() ?? collect();

        $elapsed = $budget ? max(0, min(100, (int) round($budget->period_start->diffInDays(min(today(), $budget->period_end)) / max(1, $budget->period_start->diffInDays($budget->period_end)) * 100))) : 0;

        return view('livewire.finance.budgets', [
            'budget' => $budget,
            'budgets' => Budget::latest('period_start')->pluck('name', 'id'),
            'rows' => $rows,
            'totals' => [
                'plannedIn' => $rows->where('type', 'in')->sum('planned'),
                'actualIn' => $rows->where('type', 'in')->sum('actual'),
                'plannedOut' => $rows->where('type', 'out')->sum('planned'),
                'actualOut' => $rows->where('type', 'out')->sum('actual'),
            ],
            'elapsed' => $elapsed,
            'canManage' => auth()->user()->can('anggaran.kelola'),
            'canApprove' => auth()->user()->can('anggaran.setujui'),
        ]);
    }
}
