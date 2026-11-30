<div>
    <x-page-header title="Presensi pegawai" subtitle="Pegawai melakukan presensi datang/pulang dari dashboard masing-masing.">
        <x-input type="month" wire:model.live="month" class="w-44" />
    </x-page-header>

    <x-card :padding="false">
        <div class="table-wrap">
            <table class="table text-xs">
                <thead>
                    <tr>
                        <th class="sticky left-0 z-10 bg-slate-50">Nama</th>
                        @foreach ($days as $d)<th class="px-1.5 text-center">{{ $d->format('d') }}</th>@endforeach
                        <th class="text-center">H</th><th class="text-center">I/S/C</th><th class="text-center">A</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($staff as $u)
                        @php $rows = $records[$u->id] ?? collect(); $h = 0; $isc = 0; $a = 0; @endphp
                        <tr>
                            <td class="sticky left-0 z-10 bg-white font-semibold whitespace-nowrap">{{ $u->name }}</td>
                            @foreach ($days as $d)
                                @php $r = $rows[$d->toDateString()] ?? null; $code = $r?->status ?? ($d->isToday() ? '' : 'A'); if ($code === 'H') $h++; elseif (in_array($code, ['I','S','C'])) $isc++; elseif ($code === 'A') $a++; @endphp
                                <td class="px-1.5 text-center" title="{{ $r?->check_in ? 'Datang '.substr($r->check_in, 0, 5) : '' }}">
                                    <span @class(['inline-flex size-6 items-center justify-center rounded-md font-bold',
                                        'bg-emerald-50 text-emerald-700' => $code === 'H', 'bg-sky-50 text-sky-700' => in_array($code, ['I', 'C']),
                                        'bg-amber-50 text-amber-700' => $code === 'S', 'bg-rose-50 text-rose-600' => $code === 'A'])>{{ $code }}</span>
                                </td>
                            @endforeach
                            <td class="text-center font-semibold">{{ $h }}</td><td class="text-center">{{ $isc }}</td><td class="text-center text-rose-600">{{ $a }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">H = hadir, I = izin, S = sakit, C = cuti, A = tanpa keterangan. Hari Minggu tidak dihitung.</p>
    </x-card>
</div>
