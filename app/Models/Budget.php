<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/** RAPBS: rencana anggaran pendapatan & belanja sekolah, dibandingkan dengan realisasi buku kas. */
class Budget extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'approved_at' => 'datetime',
    ];

    public const STATUSES = [
        'draft' => ['Draf', 'slate'],
        'submitted' => ['Menunggu pengesahan', 'amber'],
        'approved' => ['Disahkan', 'emerald'],
    ];

    public function items(): HasMany
    {
        return $this->hasMany(BudgetItem::class)->orderBy('type')->orderBy('category');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Rencana vs realisasi per jenis & kategori. Realisasi diambil dari buku kas pada periode anggaran.
     *
     * @return Collection<int, array{type: string, category: string, planned: int, actual: int, percent: int}>
     */
    public function realization(): Collection
    {
        $planned = $this->items->groupBy(fn ($i) => $i->type.'|'.$i->category)->map->sum('amount');

        $actual = CashTransaction::whereBetween('date', [$this->period_start, $this->period_end])
            ->selectRaw('type, category, sum(amount) as total')
            ->groupBy('type', 'category')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->type.'|'.$r->category => (int) $r->total]);

        return $planned->keys()->merge($actual->keys())->unique()
            ->map(function ($key) use ($planned, $actual) {
                [$type, $category] = explode('|', $key, 2);
                $plan = (int) ($planned[$key] ?? 0);
                $real = (int) ($actual[$key] ?? 0);

                return [
                    'type' => $type,
                    'category' => $category,
                    'planned' => $plan,
                    'actual' => $real,
                    'percent' => $plan > 0 ? (int) round($real / $plan * 100) : ($real > 0 ? 100 : 0),
                ];
            })
            ->sortBy(fn ($r) => ($r['type'] === 'in' ? '0' : '1').$r['category'])
            ->values();
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? 'slate';
    }

    public function activityLabel(): string
    {
        return 'Anggaran: '.$this->name;
    }
}
