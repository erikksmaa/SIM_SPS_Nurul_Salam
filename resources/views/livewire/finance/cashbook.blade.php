<div>
    <x-page-header title="Kas & transaksi" :subtitle="'Periode '.tanggal($month.'-01', 'F Y').($closedUntil ? ' · Pembukuan ditutup s.d. '.tanggal($closedUntil, 'd M Y') : '')">
        <x-input type="month" wire:model.live="month" class="w-44" />
        @if ($canManage)
            <x-button variant="secondary" icon="lock" wire:click="closeMonth" wire:confirm="Tutup pembukuan bulan ini? Transaksi pada periode ini tidak bisa ditambah lagi.">Tutup buku</x-button>
            <x-button variant="secondary" icon="plus" wire:click="create('in')">Pemasukan</x-button>
            <x-button icon="minus" wire:click="create('out')">Pengeluaran</x-button>
        @endif
    </x-page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Saldo awal" :value="rupiah($opening)" icon="wallet" color="langit" />
        <x-stat label="Pemasukan" :value="rupiah($income)" icon="trending-up" />
        <x-stat label="Pengeluaran" :value="rupiah($expense)" icon="trending-down" color="mentari" />
        <x-stat label="Saldo akhir" :value="rupiah($closing)" icon="piggy-bank" color="violet" />
    </div>

    <div class="mb-6 grid gap-6 xl:grid-cols-[1.6fr_1fr]">
        <x-card title="Arus kas 6 bulan">
            <div class="h-64" wire:key="chart-{{ $month }}" x-data="chart(@js($chart))"><canvas x-ref="canvas"></canvas></div>
        </x-card>
        <x-card title="Pengeluaran per kategori">
            <ul class="space-y-3">
                @forelse ($byCategory as $cat => $sum)
                    <li>
                        <div class="flex justify-between text-sm"><span>{{ $cat }}</span><span class="font-semibold">{{ rupiah($sum) }}</span></div>
                        <div class="mt-1 h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full bg-mentari" style="width: {{ $expense ? round($sum / $expense * 100) : 0 }}%"></div></div>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Belum ada pengeluaran.</li>
                @endforelse
            </ul>
        </x-card>
    </div>

    <x-card title="Buku kas" :subtitle="$showBalance ? null : 'Saldo berjalan hanya tampil saat tanpa filter dan urut tanggal naik.'" :padding="false">
        <x-table.toolbar :table="$table" sort-menu>
            @can('kas.ekspor')
                <x-button variant="secondary" icon="file-down" wire:click="export">Ekspor CSV</x-button>
            @endcan
        </x-table.toolbar>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <x-table.th-sort :table="$table" column="date">Tanggal</x-table.th-sort>
                        <th>Keterangan</th><th>Kategori</th><th>Akun</th>
                        <th class="text-right">Masuk</th>
                        <th class="text-right">Keluar</th>
                        @if ($showBalance)<th class="text-right">Saldo</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $t)
                        <tr>
                            <td class="whitespace-nowrap">{{ tanggal($t->date, 'd M') }}</td>
                            <td>{{ $t->description }}@if ($t->payment_id)<x-badge color="brand" class="ml-1">otomatis</x-badge>@endif</td>
                            <td>{{ $t->category }}</td>
                            <td class="text-sm text-slate-500">{{ $t->account }}</td>
                            <td class="text-right text-emerald-700">{{ $t->type === 'in' ? rupiah($t->amount, false) : '' }}</td>
                            <td class="text-right text-rose-600">{{ $t->type === 'out' ? rupiah($t->amount, false) : '' }}</td>
                            @if ($showBalance)<td class="text-right font-semibold">{{ rupiah($t->balance, false) }}</td>@endif
                        </tr>
                    @empty
                        <x-table.empty :table="$table" colspan="7" icon="wallet" title="Belum ada transaksi bulan ini" />
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-table.footer :rows="$transactions" />
    </x-card>

    <x-modal wire:model="showForm" :title="($form['type'] ?? '') === 'in' ? 'Catat pemasukan' : 'Catat pengeluaran'">
        <form wire:submit="save" id="cash-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Tanggal" type="date" wire:model="form.date" />
            <x-select label="Akun" wire:model="form.account" :options="['Kas Tunai' => 'Kas Tunai', 'Rekening Bank' => 'Rekening Bank']" />
            <x-select label="Kategori" wire:model="form.category" placeholder="Pilih kategori" class="sm:col-span-2"
                :options="array_combine($c = (($form['type'] ?? 'out') === 'in' ? \App\Models\CashTransaction::CATEGORIES_IN : \App\Models\CashTransaction::CATEGORIES_OUT), $c)" />
            <x-input label="Nominal" type="number" prefix="Rp" wire:model="form.amount" class="sm:col-span-2" />
            <x-input label="Keterangan" wire:model="form.description" class="sm:col-span-2" />
            <x-file-input label="Bukti transaksi (nota/kuitansi)" wire:model="proof" class="sm:col-span-2" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="cash-form" wire:target="save,proof">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
