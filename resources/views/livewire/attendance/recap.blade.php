<div>
    <x-page-header title="Rekap presensi" :subtitle="$group?->name.' · '.tanggal($month.'-01', 'F Y')">
        <x-select wire:model.live="groupId" class="w-48">@foreach ($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</x-select>
        <x-input type="month" wire:model.live="month" class="w-44" />
    </x-page-header>

    <x-card :padding="false">
        <x-table.toolbar :table="$table" :per-page="false">
            @if ($group)
                @can('rekap_presensi.ekspor')
                    <x-button variant="secondary" icon="file-down" wire:click="export">Ekspor CSV</x-button>
                @endcan
            @endif
        </x-table.toolbar>
        <div class="table-wrap">
            <table class="table text-xs">
                <thead>
                    <tr>
                        <x-table.th-sort :table="$table" column="name" class="sticky left-0 z-10 bg-slate-50">Nama</x-table.th-sort>
                        @foreach ($days as $d)<th @class(['px-1 text-center', 'text-brand-700' => $d->isToday()])>{{ $d->format('d') }}<br><span class="font-normal">{{ mb_substr($d->translatedFormat('D'), 0, 2) }}</span></th>@endforeach
                        @foreach (['H', 'S', 'I', 'A'] as $c)<th class="text-center">{{ $c }}</th>@endforeach
                        <x-table.th-sort :table="$table" column="hadir" class="text-center">% hadir</x-table.th-sort>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $s)
                        @php $r = $records[$s->id] ?? collect(); $count = $r->countBy('status'); $total = $r->count(); @endphp
                        <tr>
                            <td class="sticky left-0 z-10 bg-white font-semibold whitespace-nowrap">{{ $s->name }}</td>
                            @foreach ($days as $d)
                                @php $code = $r[$d->toDateString()]->status ?? ''; @endphp
                                <td class="px-1 text-center">
                                    <span @class(['inline-flex size-6 items-center justify-center rounded-md font-bold',
                                        'bg-emerald-50 text-emerald-700' => $code === 'H', 'bg-amber-50 text-amber-700' => $code === 'S',
                                        'bg-sky-50 text-sky-700' => $code === 'I', 'bg-rose-50 text-rose-600' => $code === 'A', 'text-slate-300' => $code === ''])>{{ $code ?: '·' }}</span>
                                </td>
                            @endforeach
                            @foreach (['H', 'S', 'I', 'A'] as $c)<td class="text-center font-semibold">{{ $count[$c] ?? 0 }}</td>@endforeach
                            <td class="text-center">{{ $total ? round(($count['H'] ?? 0) / $total * 100) : 0 }}%</td>
                        </tr>
                    @empty
                        <x-table.empty :table="$table" colspan="99" icon="chart-column" title="Belum ada data" />
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($students->isNotEmpty())<p class="border-t border-slate-100 px-5 py-4 text-sm text-slate-500">Menampilkan <span class="font-semibold text-tinta">{{ $students->count() }}</span> anak</p>@endif
    </x-card>
</div>
