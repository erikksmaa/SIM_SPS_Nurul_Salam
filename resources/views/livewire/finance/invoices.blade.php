<div x-on:open-receipt.window="window.open($event.detail.url, '_blank')">
    <x-page-header title="Tagihan" subtitle="Tagihan SPP terbit otomatis setiap tanggal 1. Tagihan lain dapat dibuat per anak, per kelompok, atau massal.">
        <x-button variant="secondary" icon="file-down" href="{{ route('exports.download', ['type' => 'invoices', 'status' => $status]) }}">Ekspor CSV</x-button>
        @if ($canManage)<x-button icon="plus" wire:click="create">Buat tagihan</x-button>@endif
    </x-page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-stat label="Total belum terbayar" :value="rupiah($totals['outstanding'])" icon="hourglass" color="mentari" />
        <x-stat label="Tagihan lewat jatuh tempo" :value="$totals['overdue']" icon="triangle-alert" color="rose" />
        <x-stat label="Diterima bulan ini" :value="rupiah($totals['paidThisMonth'])" icon="circle-check" />
    </div>

    <x-card :padding="false">
        <x-slot:actions>
            <x-select wire:model.live="status" :options="['outstanding' => 'Belum lunas', 'overdue' => 'Lewat jatuh tempo', 'paid' => 'Lunas', 'cancelled' => 'Dibatalkan', '' => 'Semua']" class="w-44" />
            <x-select wire:model.live="feeType" :options="$feeTypes" placeholder="Semua jenis" class="w-44" />
            <x-search wire:model.live.debounce.400ms="search" placeholder="Nama / nomor..." class="w-56" />
        </x-slot:actions>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Tagihan</th><th>Anak</th><th>Jatuh tempo</th><th class="text-right">Total</th><th class="text-right">Sisa</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($invoices as $inv)
                        <tr wire:key="inv-{{ $inv->id }}">
                            <td><p class="font-semibold">{{ $inv->title }}</p><p class="font-mono text-xs text-slate-500">{{ $inv->number }}</p></td>
                            <td>{{ $inv->payer_name }}<p class="text-xs text-slate-500">{{ $inv->student?->classGroup?->name ?? ($inv->registration ? 'Calon peserta didik' : '') }}</p></td>
                            <td @class(['text-rose-600 font-semibold' => $inv->is_overdue])>{{ tanggal($inv->due_date, 'd M Y') }}</td>
                            <td class="text-right">{{ rupiah($inv->total) }}@if ($inv->discount)<p class="text-xs text-slate-500">potongan {{ rupiah($inv->discount) }}</p>@endif</td>
                            <td class="text-right font-semibold">{{ rupiah($inv->remaining) }}</td>
                            <td><x-badge :color="$inv->status_color">{{ $inv->status_label }}</x-badge></td>
                            <td class="text-right whitespace-nowrap">
                                @if ($canManage && in_array($inv->status, ['unpaid', 'partial']))
                                    <x-button size="sm" wire:click="openPay({{ $inv->id }})">Catat bayar</x-button>
                                    @if ($inv->paid_amount == 0)
                                        <button type="button" class="btn-icon hover:text-rose-600" wire:click="cancel({{ $inv->id }})" wire:confirm="Batalkan tagihan ini?" title="Batalkan"><x-icon name="ban" class="size-4" /></button>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-empty icon="receipt" title="Tidak ada tagihan" text="Ubah filter untuk melihat tagihan lain." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4">{{ $invoices->links() }}</div>
    </x-card>

    <x-modal wire:model="showForm" title="Buat tagihan" max-width="max-w-2xl">
        <form wire:submit="save" id="invoice-form" class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <span class="form-label">Ditagihkan kepada</span>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (['group' => 'Satu kelompok', 'all' => 'Semua anak aktif', 'student' => 'Satu anak'] as $k => $l)
                        <label class="cursor-pointer"><input type="radio" wire:model.live="form.target" value="{{ $k }}" class="peer sr-only"><span class="block rounded-xl border border-slate-200 p-3 text-center text-sm font-semibold peer-checked:border-brand-500 peer-checked:bg-brand-50">{{ $l }}</span></label>
                    @endforeach
                </div>
            </div>
            @if (($form['target'] ?? '') === 'group')
                <x-select label="Kelompok" wire:model="form.class_group_id" :options="$groups" placeholder="Pilih kelompok" class="sm:col-span-2" />
            @elseif (($form['target'] ?? '') === 'student')
                <x-select label="Anak" wire:model="form.student_id" :options="$students" placeholder="Pilih anak" class="sm:col-span-2" />
            @endif
            <x-select label="Jenis biaya" wire:model.live="form.fee_type_id" :options="$feeTypes" />
            <x-input label="Periode (khusus bulanan)" type="month" wire:model="form.period" />
            <x-input label="Judul tagihan" wire:model="form.title" class="sm:col-span-2" />
            <x-input label="Nominal" type="number" prefix="Rp" wire:model="form.amount" />
            <x-input label="Potongan / keringanan" type="number" prefix="Rp" wire:model="form.discount" />
            <x-input label="Jatuh tempo" type="date" wire:model="form.due_date" />
            <x-input label="Catatan" wire:model="form.note" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="invoice-form" wire:target="save">Terbitkan tagihan</x-button></x-slot:footer>
    </x-modal>

    <x-modal wire:model="showPay" title="Catat pembayaran langsung">
        <form wire:submit="recordPayment" id="pay-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Jumlah dibayar" type="number" prefix="Rp" wire:model="pay.amount" hint="Bisa sebagian / cicilan" class="sm:col-span-2" />
            <x-select label="Metode" wire:model="pay.method" :options="['tunai' => 'Tunai', 'transfer' => 'Transfer']" />
            <x-input label="Tanggal bayar" type="date" wire:model="pay.paid_at" />
            <x-input label="Catatan" wire:model="pay.note" class="sm:col-span-2" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="pay-form" icon="printer" wire:target="recordPayment">Simpan & cetak kuitansi</x-button></x-slot:footer>
    </x-modal>
</div>
