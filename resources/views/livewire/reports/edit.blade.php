<div>
    <x-page-header :title="'Laporan '.$report->student->name" :subtitle="$report->academicYear->label.' · '.($report->student->classGroup?->name ?? '-')" :back="route('reports.index')">
        <x-badge :color="$report->status_color" class="px-3 py-1 text-sm">{{ $report->status_label }}</x-badge>
        <x-button variant="secondary" icon="printer" href="{{ route('reports.print', $report) }}" target="_blank">Pratinjau cetak</x-button>
    </x-page-header>

    @if ($report->status === 'revision' && $report->revision_note)
        <x-alert type="warning" class="mb-6"><strong>Catatan revisi kepala sekolah:</strong> {{ $report->revision_note }}</x-alert>
    @endif
    @if ($report->is_locked)
        <x-alert type="info" icon="lock" class="mb-6">Laporan terkunci karena sudah diajukan/disahkan. @if ($report->approver)Disahkan oleh {{ $report->approver->name }} pada {{ tanggal($report->approved_at) }}.@endif</x-alert>
    @endif

    @php $summary = $report->summary ?? []; $att = $summary['attendance'] ?? []; @endphp
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Hadir" :value="($att['H'] ?? 0).' hari'" icon="calendar-check" />
        <x-stat label="Sakit / izin" :value="(($att['S'] ?? 0) + ($att['I'] ?? 0)).' hari'" icon="thermometer" color="mentari" />
        <x-stat label="Berat badan" :value="($summary['growth_last']['weight'] ?? '-').' kg'" :hint="isset($summary['growth_first']['weight']) ? 'Awal semester '.$summary['growth_first']['weight'].' kg' : null" icon="scale" color="langit" />
        <x-stat label="Tinggi badan" :value="($summary['growth_last']['height'] ?? '-').' cm'" :hint="isset($summary['growth_first']['height']) ? 'Awal semester '.$summary['growth_first']['height'].' cm' : null" icon="ruler" color="jambu" />
    </div>

    @error('narratives')<x-alert type="danger" class="mb-6">{{ $message }}</x-alert>@enderror

    <div class="space-y-5">
        @foreach ($aspects as $aspect)
            @php $obs = $observations[$aspect->id] ?? collect(); @endphp
            <x-card :title="$aspect->name" :subtitle="$obs->count().' observasi semester ini'">
                <div class="grid gap-5 lg:grid-cols-[1fr_320px]">
                    <div>
                        @if ($canEdit)
                            <textarea wire:model="narratives.{{ $aspect->code }}" rows="5" class="form-control leading-relaxed" placeholder="Tuliskan narasi perkembangan Ananda pada aspek ini…"></textarea>
                        @else
                            <p class="leading-relaxed whitespace-pre-line text-slate-700">{{ $narratives[$aspect->code] ?? '—' }}</p>
                        @endif
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-4">
                        <p class="text-xs font-semibold text-slate-500">Bukti observasi</p>
                        <ul class="mt-2 max-h-40 space-y-2 overflow-y-auto text-xs">
                            @forelse ($obs->take(6) as $o)
                                <li><x-badge :color="$o->level_color">{{ $o->level }}</x-badge> {{ $o->note }}</li>
                            @empty
                                <li class="text-slate-400">Belum ada observasi untuk aspek ini.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </x-card>
        @endforeach

        <x-card title="Catatan guru & saran pendampingan di rumah">
            <div class="grid gap-5 lg:grid-cols-2">
                @if ($canEdit)
                    <x-textarea label="Catatan guru (kekuatan & potensi Ananda)" wire:model="teacherNote" rows="4" />
                    <x-textarea label="Saran kegiatan pendampingan di rumah" wire:model="homeRecommendation" rows="4" />
                @else
                    <x-info label="Catatan guru"><span class="whitespace-pre-line">{{ $teacherNote }}</span></x-info>
                    <x-info label="Saran pendampingan di rumah"><span class="whitespace-pre-line">{{ $homeRecommendation }}</span></x-info>
                @endif
            </div>
        </x-card>
    </div>

    @php $hasActions = $canEdit || (auth()->user()->can('laporan_perkembangan.setujui') && $report->status === 'submitted') || ($report->status === 'approved' && (auth()->user()->can('laporan_perkembangan.setujui') || auth()->user()->can('laporan_perkembangan.kelola'))); @endphp
    @if ($hasActions)
    <div class="sticky bottom-4 mt-6 flex flex-wrap items-end justify-end gap-2 rounded-2xl bg-white/90 p-3 shadow-lg ring-1 ring-slate-100 backdrop-blur">
        @if ($canEdit)
            <x-button variant="secondary" icon="save" wire:click="save">Simpan draf</x-button>
            <x-button icon="send" wire:click="save(true)" wire:confirm="Ajukan laporan ke kepala sekolah? Laporan tidak bisa diubah sampai ada permintaan revisi.">Ajukan pengesahan</x-button>
        @endif
        @if (auth()->user()->can('laporan_perkembangan.setujui') && $report->status === 'submitted')
            <x-input wire:model="revisionNote" placeholder="Catatan revisi untuk guru" class="w-full sm:w-80" />
            <x-button variant="secondary" icon="undo-2" wire:click="requestRevision">Minta revisi</x-button>
            <x-button icon="stamp" wire:click="approve" wire:confirm="Sahkan laporan ini?">Sahkan</x-button>
        @endif
        @if ($report->status === 'approved' && (auth()->user()->can('laporan_perkembangan.setujui') || auth()->user()->can('laporan_perkembangan.kelola')))
            <x-button icon="send" wire:click="publish" wire:confirm="Terbitkan laporan ke portal orang tua?">Terbitkan ke wali</x-button>
        @endif
    </div>
    @endif
</div>
