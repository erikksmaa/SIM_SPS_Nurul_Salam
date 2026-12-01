<div>
    <x-page-header title="Verifikasi pembayaran" subtitle="Periksa bukti transfer dari wali. Setelah diverifikasi, kuitansi terbit dan kas tercatat otomatis.">
        @if ($pendingCount)<x-badge color="amber" dot>{{ $pendingCount }} menunggu verifikasi</x-badge>@endif
    </x-page-header>

    <x-card :padding="false" class="mb-4">
        <x-table.toolbar :table="$table" sort-menu :bordered="false" />
    </x-card>

    <div class="space-y-3">
        @forelse ($payments as $p)
            <div class="card grid gap-4 p-5 lg:grid-cols-[1fr_auto]" wire:key="pay-{{ $p->id }}">
                <div class="flex gap-4">
                    @if ($p->proof_url)
                        <a href="{{ $p->proof_url }}" target="_blank" class="flex size-20 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 hover:bg-slate-200" title="Lihat bukti">
                            <x-icon name="file-image" class="size-7" />
                        </a>
                    @endif
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-display text-lg font-semibold">{{ rupiah($p->amount) }}</p>
                            <x-badge :color="$p->status_color">{{ $p->status_label }}</x-badge>
                            <x-badge>{{ ucfirst($p->method) }}</x-badge>
                        </div>
                        <p class="text-sm">{{ $p->invoice->title }} · <span class="font-semibold">{{ $p->invoice->payer_name }}</span> {{ $p->invoice->student?->classGroup ? '('.$p->invoice->student->classGroup->name.')' : '' }}</p>
                        <p class="text-xs text-slate-500">Dibayar {{ tanggal($p->paid_at) }} · dikirim {{ $p->submitter?->name }} {{ $p->created_at->diffForHumans() }} · sisa tagihan {{ rupiah($p->invoice->remaining) }}</p>
                        @if ($p->note)<p class="mt-1 text-sm text-slate-600">“{{ $p->note }}”</p>@endif
                        @if ($p->rejection_reason)<p class="mt-1 text-sm text-rose-600">Ditolak: {{ $p->rejection_reason }}</p>@endif
                    </div>
                </div>
                <div class="flex flex-wrap items-start gap-2 lg:justify-end">
                    @if ($p->status === 'pending')
                        <x-input wire:model="reasons.{{ $p->id }}" placeholder="Alasan jika ditolak" class="w-52" />
                        <x-button variant="secondary" wire:click="reject({{ $p->id }})">Tolak</x-button>
                        <x-button icon="badge-check" wire:click="verify({{ $p->id }})">Verifikasi</x-button>
                    @elseif ($p->status === 'verified')
                        <a href="{{ route('finance.receipt', $p) }}" target="_blank" class="btn btn-secondary btn-sm"><x-icon name="printer" class="size-4" /> {{ $p->receipt_number }}</a>
                    @endif
                </div>
            </div>
        @empty
            <x-card><x-table.empty :table="$table" :row="false" icon="badge-check" title="Tidak ada pembayaran" text="Bukti transfer yang diunggah wali akan muncul di sini." /></x-card>
        @endforelse
    </div>
    @if ($payments->total())<x-card :padding="false" class="mt-5"><x-table.footer :rows="$payments" :bordered="false" /></x-card>@endif
</div>
