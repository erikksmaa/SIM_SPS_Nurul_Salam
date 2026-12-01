<div>
    <x-page-header title="Izin & sakit dari wali" subtitle="Pengajuan yang dikonfirmasi otomatis tercatat di presensi." />

    <div>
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
    </div>

    <x-card title="Riwayat" class="mt-6" :padding="false">
        <x-table.toolbar :table="$table" />
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Anak</th>
                        <x-table.th-sort :table="$table" column="start_date">Tanggal izin</x-table.th-sort>
                        <th>Alasan</th>
                        <x-table.th-sort :table="$table" column="reviewed_at">Dikonfirmasi</x-table.th-sort>
                        <th class="text-right">Keputusan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($history as $leave)
                        <tr wire:key="h-{{ $leave->id }}">
                            <td class="font-semibold">{{ $leave->student->name }}</td>
                            <td>{{ $leave->type_label }} · {{ tanggal($leave->start_date, 'd M') }}{{ $leave->end_date->ne($leave->start_date) ? ' – '.tanggal($leave->end_date, 'd M') : '' }} {{ $leave->end_date->format('Y') }}</td>
                            <td class="text-sm">{{ \Illuminate\Support\Str::limit($leave->reason, 60) }}</td>
                            <td class="text-sm text-slate-500">{{ tanggal($leave->reviewed_at, 'd M Y') }}</td>
                            <td class="text-right"><x-badge :color="$leave->status === 'approved' ? 'emerald' : 'rose'">{{ $leave->status === 'approved' ? 'Dikonfirmasi' : 'Ditolak' }}</x-badge></td>
                        </tr>
                    @empty
                        <x-table.empty :table="$table" colspan="5" icon="history" title="Belum ada riwayat" />
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-table.footer :rows="$history" />
    </x-card>
</div>
