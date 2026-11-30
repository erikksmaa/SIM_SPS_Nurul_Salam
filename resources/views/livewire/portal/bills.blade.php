<div>
    <x-page-header title="Tagihan & pembayaran" subtitle="Semua tagihan untuk anak-anak yang terhubung dengan akun Anda." />

    <div class="grid gap-6 xl:grid-cols-[1.4fr_1fr]">
        <div class="space-y-6">
            <x-card title="Belum lunas" :subtitle="'Total '.rupiah($outstanding->sum('remaining'))" :padding="false">
                <ul class="divide-y divide-slate-100">
                    @forelse ($outstanding as $inv)
                        @php $pending = $inv->payments->where('status', 'pending')->sum('amount'); @endphp
                        <li class="flex flex-wrap items-center gap-4 px-5 py-4" wire:key="o-{{ $inv->id }}">
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold">{{ $inv->title }}</p>
                                <p class="text-sm text-slate-500">{{ $inv->student->nickname ?: $inv->student->name }} · jatuh tempo <span @class(['font-semibold text-rose-600' => $inv->is_overdue])>{{ tanggal($inv->due_date, 'd M Y') }}</span></p>
                                @if ($pending)<x-badge color="amber" class="mt-1">{{ rupiah($pending) }} menunggu verifikasi</x-badge>@endif
                            </div>
                            <div class="text-right"><p class="font-display text-lg font-semibold">{{ rupiah($inv->remaining) }}</p>@if ($inv->paid_amount)<p class="text-xs text-slate-500">dari {{ rupiah($inv->total) }}</p>@endif</div>
                            <x-button size="sm" icon="upload" wire:click="openPay({{ $inv->id }})">Kirim bukti</x-button>
                        </li>
                    @empty
                        <li><x-empty icon="party-popper" title="Semua tagihan lunas" text="Terima kasih, Ayah Bunda." /></li>
                    @endforelse
                </ul>
            </x-card>

            <x-card title="Riwayat pembayaran" :padding="false">
                <ul class="divide-y divide-slate-100">
                    @forelse ($payments as $p)
                        <li class="flex items-center justify-between gap-3 px-5 py-3">
                            <span><span class="block font-semibold">{{ rupiah($p->amount) }} · {{ $p->invoice->title }}</span><span class="text-xs text-slate-500">{{ tanggal($p->paid_at) }} · {{ ucfirst($p->method) }}@if ($p->rejection_reason) · <span class="text-rose-600">{{ $p->rejection_reason }}</span>@endif</span></span>
                            @if ($p->status === 'verified')
                                <a href="{{ route('finance.receipt', $p) }}" target="_blank" class="btn btn-secondary btn-sm"><x-icon name="receipt" class="size-4" /> Kuitansi</a>
                            @else
                                <x-badge :color="$p->status_color">{{ $p->status_label }}</x-badge>
                            @endif
                        </li>
                    @empty
                        <li class="px-5 py-6 text-sm text-slate-500">Belum ada pembayaran.</li>
                    @endforelse
                </ul>
            </x-card>
        </div>

        <x-card title="Cara pembayaran">
            <ol class="space-y-4 text-sm">
                <li class="flex gap-3"><span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-brand-50 font-bold text-brand-700">1</span><span>Transfer ke <strong>{{ setting('bank_name') }} {{ setting('bank_account') }}</strong> a.n. {{ setting('bank_holder') }}, atau bayar tunai ke bendahara di sekolah.</span></li>
                <li class="flex gap-3"><span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-brand-50 font-bold text-brand-700">2</span><span>Tekan <strong>Kirim bukti</strong> pada tagihan, lalu unggah foto bukti transfer.</span></li>
                <li class="flex gap-3"><span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-brand-50 font-bold text-brand-700">3</span><span>Kuitansi digital terbit setelah bendahara memverifikasi (biasanya 1×24 jam kerja).</span></li>
            </ol>
            <p class="mt-5 text-xs text-slate-500">Pembayaran sebagian/cicilan diperbolehkan. Butuh keringanan? Hubungi bendahara sekolah.</p>
        </x-card>
    </div>

    <x-modal wire:model="showPay" title="Kirim bukti transfer">
        <form wire:submit="submit" id="proof-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Jumlah transfer" type="number" prefix="Rp" wire:model="form.amount" />
            <x-input label="Tanggal transfer" type="date" wire:model="form.paid_at" />
            <x-file-input label="Foto / PDF bukti transfer" wire:model="proof" class="sm:col-span-2" :preview="$proof && str_starts_with($proof->getMimeType(), 'image/') ? $proof->temporaryUrl() : null" />
            <x-input label="Catatan (opsional)" wire:model="form.note" placeholder="Contoh: transfer dari rekening a.n. Hendra" class="sm:col-span-2" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="proof-form" icon="send" wire:target="submit,proof">Kirim</x-button></x-slot:footer>
    </x-modal>
</div>
