<div>
    <x-page-header title="Rencana & realisasi anggaran" subtitle="RAPBS disusun bendahara, disahkan kepala sekolah. Realisasi dihitung otomatis dari buku kas sesuai kategori.">
        @if ($budgets->isNotEmpty())
            <x-select wire:model.live="budgetId" :options="$budgets" class="w-56" />
        @endif
        @if ($canManage)<x-button icon="plus" wire:click="createBudget">Anggaran baru</x-button>@endif
    </x-page-header>

    @if (! $budget)
        <x-card><x-empty icon="scale" title="Belum ada RAPBS" text="Buat rencana anggaran tahun ajaran, lalu tambahkan pos pendapatan dan belanja." /></x-card>
    @else
        <div class="mb-6 flex flex-wrap items-center gap-3">
            <x-badge :color="$budget->status_color">{{ $budget->status_label }}</x-badge>
            <span class="text-sm text-slate-500">Periode {{ tanggal($budget->period_start) }} – {{ tanggal($budget->period_end) }} · berjalan {{ $elapsed }}%</span>
            @if ($budget->approver)<span class="text-sm text-slate-500">· disahkan {{ $budget->approver->name }}, {{ tanggal($budget->approved_at, 'd M Y') }}</span>@endif
            <div class="ml-auto flex flex-wrap gap-2">
                @if ($canManage && $budget->status === 'draft')
                    <x-button variant="secondary" icon="plus" wire:click="createItem('in')">Pos pendapatan</x-button>
                    <x-button variant="secondary" icon="plus" wire:click="createItem('out')">Pos belanja</x-button>
                    <x-button icon="send" wire:click="submit" wire:confirm="Ajukan anggaran ke kepala sekolah? Pos tidak dapat diubah selama ditinjau.">Ajukan pengesahan</x-button>
                @endif
                @if ($canApprove && $budget->status === 'submitted')
                    <x-button variant="secondary" wire:click="decide('draft')">Kembalikan</x-button>
                    <x-button icon="stamp" wire:click="decide('approved')">Sahkan</x-button>
                @endif
            </div>
        </div>

        <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat label="Rencana pendapatan" :value="rupiah($totals['plannedIn'])" icon="target" color="langit" />
            <x-stat label="Realisasi pendapatan" :value="rupiah($totals['actualIn'])" icon="trending-up" :hint="($totals['plannedIn'] ? round($totals['actualIn'] / $totals['plannedIn'] * 100) : 0).'% dari rencana'" />
            <x-stat label="Rencana belanja" :value="rupiah($totals['plannedOut'])" icon="scale" color="violet" />
            <x-stat label="Realisasi belanja" :value="rupiah($totals['actualOut'])" icon="trending-down" color="mentari" :hint="($totals['plannedOut'] ? round($totals['actualOut'] / $totals['plannedOut'] * 100) : 0).'% dari rencana'" />
        </div>

        <div class="grid gap-6 xl:grid-cols-[1.3fr_1fr]">
            <x-card title="Realisasi per kategori" subtitle="Garis tipis menandai persentase waktu anggaran yang sudah berjalan" :padding="false">
                <ul class="divide-y divide-slate-100">
                    @forelse ($rows as $r)
                        @php $over = $r['type'] === 'out' && $r['percent'] > 100; $unplanned = $r['planned'] === 0; @endphp
                        <li class="px-5 py-3">
                            <div class="flex flex-wrap items-baseline justify-between gap-2 text-sm">
                                <span class="font-semibold">
                                    <x-badge :color="$r['type'] === 'in' ? 'emerald' : 'amber'">{{ $r['type'] === 'in' ? 'Masuk' : 'Keluar' }}</x-badge>
                                    {{ $r['category'] }}
                                    @if ($unplanned)<x-badge color="rose">tidak dianggarkan</x-badge>@endif
                                </span>
                                <span class="text-slate-500">{{ rupiah($r['actual']) }} / {{ rupiah($r['planned']) }} · <span @class(['font-semibold', 'text-rose-600' => $over, 'text-tinta' => ! $over])>{{ $r['percent'] }}%</span></span>
                            </div>
                            <div class="relative mt-1.5 h-2 rounded-full bg-slate-100">
                                <div @class(['h-2 rounded-full', 'bg-rose-500' => $over || $unplanned, 'bg-brand-600' => ! $over && ! $unplanned && $r['type'] === 'in', 'bg-mentari' => ! $over && ! $unplanned && $r['type'] === 'out']) style="width: {{ min(100, $r['percent']) }}%"></div>
                                <div class="absolute -top-0.5 h-3 w-0.5 bg-tinta/40" style="left: {{ $elapsed }}%"></div>
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-slate-500">Belum ada pos anggaran.</li>
                    @endforelse
                </ul>
            </x-card>

            <x-card title="Pos anggaran" :subtitle="$budget->items->count().' pos'" :padding="false">
                <div class="table-wrap">
                    <table class="table">
                        <tbody>
                            @foreach (['in' => 'Pendapatan', 'out' => 'Belanja'] as $type => $label)
                                <tr class="bg-slate-50"><td colspan="2" class="text-xs font-bold uppercase text-slate-500">{{ $label }}</td></tr>
                                @forelse ($budget->items->where('type', $type) as $item)
                                    <tr wire:key="bi-{{ $item->id }}">
                                        <td>
                                            @if ($canManage && $budget->status === 'draft')
                                                <button type="button" class="text-left hover:text-brand-700" wire:click="editItem({{ $item->id }})"><span class="block font-semibold">{{ $item->description }}</span></button>
                                            @else
                                                <span class="block font-semibold">{{ $item->description }}</span>
                                            @endif
                                            <span class="text-xs text-slate-500">{{ $item->category }}</span>
                                        </td>
                                        <td class="text-right whitespace-nowrap">{{ rupiah($item->amount) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="2" class="text-sm text-slate-400">Belum ada pos {{ strtolower($label) }}.</td></tr>
                                @endforelse
                            @endforeach
                            <tr class="font-semibold"><td>Selisih rencana (pendapatan − belanja)</td><td @class(['text-right', 'text-rose-600' => $totals['plannedIn'] < $totals['plannedOut']])>{{ rupiah($totals['plannedIn'] - $totals['plannedOut']) }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>
    @endif

    <x-modal wire:model="showBudgetForm" title="Anggaran baru">
        <form wire:submit="saveBudget" id="budget-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Nama" wire:model="budgetForm.name" class="sm:col-span-2" />
            <x-input label="Mulai" type="date" wire:model="budgetForm.period_start" />
            <x-input label="Selesai" type="date" wire:model="budgetForm.period_end" />
            @if ($budgets->isNotEmpty())
                <x-select label="Salin pos dari" wire:model="budgetForm.copy_from" :options="$budgets" placeholder="Mulai dari kosong" class="sm:col-span-2" />
            @endif
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="budget-form" wire:target="saveBudget">Buat</x-button></x-slot:footer>
    </x-modal>

    <x-modal wire:model="showItemForm" :title="($itemForm['type'] ?? 'out') === 'in' ? 'Pos pendapatan' : 'Pos belanja'">
        <form wire:submit="saveItem" id="item-form" class="grid gap-4">
            <x-select label="Kategori (sama dengan kategori buku kas)" wire:model="itemForm.category" placeholder="Pilih kategori"
                :options="array_combine($c = (($itemForm['type'] ?? 'out') === 'in' ? \App\Models\CashTransaction::CATEGORIES_IN : \App\Models\CashTransaction::CATEGORIES_OUT), $c)" />
            <x-input label="Uraian" wire:model="itemForm.description" placeholder="mis. Honor 4 pendidik × 12 bulan" />
            <x-input label="Nominal setahun" type="number" prefix="Rp" wire:model="itemForm.amount" />
        </form>
        <x-slot:footer>
            @if ($editingItemId)<x-button variant="secondary" icon="trash-2" class="mr-auto" wire:click="deleteItem({{ $editingItemId }})" wire:confirm="Hapus pos ini?">Hapus</x-button>@endif
            <x-button variant="secondary" x-on:click="open = false">Batal</x-button>
            <x-button type="submit" form="item-form" wire:target="saveItem">Simpan</x-button>
        </x-slot:footer>
    </x-modal>
</div>
