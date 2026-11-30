<div>
    <x-page-header title="Izin & sakit dari wali" subtitle="Pengajuan yang dikonfirmasi otomatis tercatat di presensi." />

    <div class="grid gap-6 xl:grid-cols-[1.3fr_1fr]">
        <x-card title="Menunggu konfirmasi" :padding="false">
            <ul class="divide-y divide-slate-100">
                @forelse ($pending as $leave)
                    <li class="px-5 py-4" wire:key="l-{{ $leave->id }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold">{{ $leave->student->name }} <x-badge :color="$leave->type === 'S' ? 'amber' : 'sky'">{{ $leave->type_label }}</x-badge></p>
                                <p class="text-sm text-slate-500">{{ tanggal($leave->start_date, 'd M') }}{{ $leave->end_date->ne($leave->start_date) ? ' – '.tanggal($leave->end_date, 'd M Y') : ' '.$leave->start_date->format('Y') }} · oleh {{ $leave->requester->name }}</p>
                                <p class="mt-2 text-sm">{{ $leave->reason }}</p>
                                @if ($leave->attachment)<a href="{{ route('files.show', ['type' => 'leave', 'id' => $leave->id]) }}" target="_blank" class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-brand-700"><x-icon name="paperclip" class="size-3.5" /> Lampiran</a>@endif
                            </div>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <x-input wire:model="notes.{{ $leave->id }}" placeholder="Pesan untuk wali (opsional)" class="min-w-48 flex-1" />
                            <x-button size="sm" icon="check" wire:click="review({{ $leave->id }}, 'approved')">Konfirmasi</x-button>
                            <x-button size="sm" variant="secondary" wire:click="review({{ $leave->id }}, 'rejected')">Tolak</x-button>
                        </div>
                    </li>
                @empty
                    <li><x-empty icon="mail-check" title="Tidak ada pengajuan baru" /></li>
                @endforelse
            </ul>
        </x-card>
        <x-card title="Riwayat" :padding="false">
            <ul class="divide-y divide-slate-100">
                @forelse ($history as $leave)
                    <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                        <span><span class="block font-semibold">{{ $leave->student->name }}</span><span class="text-slate-500">{{ $leave->type_label }} · {{ tanggal($leave->start_date, 'd M') }}</span></span>
                        <x-badge :color="$leave->status === 'approved' ? 'emerald' : 'rose'">{{ $leave->status === 'approved' ? 'Dikonfirmasi' : 'Ditolak' }}</x-badge>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-slate-500">Belum ada riwayat.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
</div>
