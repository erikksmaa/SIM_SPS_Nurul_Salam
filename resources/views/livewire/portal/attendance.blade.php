<div>
    <x-page-header :title="'Kehadiran '.($child->nickname ?: $child->name)" subtitle="Ajukan izin atau sakit langsung dari sini — guru akan mengonfirmasi.">
        <x-input type="month" wire:model.live="month" class="w-44" />
        <x-button icon="plus" wire:click="create">Ajukan izin / sakit</x-button>
    </x-page-header>

    <div class="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
        @foreach (\App\Models\Attendance::STATUSES as $code => [$label, $color])
            <div class="card p-5"><p class="text-sm text-slate-500">{{ $label }}</p><p class="font-display text-3xl font-semibold">{{ $summary[$code] ?? 0 }}</p></div>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-[1.4fr_1fr]">
        <x-card :title="tanggal($start, 'F Y')">
            <div class="grid grid-cols-7 gap-1.5 text-center text-xs font-semibold text-slate-500">
                @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $d)<div class="py-1">{{ $d }}</div>@endforeach
                @for ($i = 1; $i < $start->dayOfWeekIso; $i++)<div></div>@endfor
                @for ($day = $start->copy(); $day->month === $start->month; $day->addDay())
                    @php $r = $records[$day->toDateString()] ?? null; @endphp
                    <div @class(['flex aspect-square flex-col items-center justify-center rounded-xl text-sm',
                        'bg-emerald-50 text-emerald-800' => $r?->status === 'H', 'bg-amber-50 text-amber-800' => $r?->status === 'S',
                        'bg-sky-50 text-sky-800' => $r?->status === 'I', 'bg-rose-50 text-rose-700' => $r?->status === 'A',
                        'text-slate-300' => $day->isSunday(), 'text-slate-600' => ! $r && ! $day->isSunday(),
                        'ring-2 ring-brand-400' => $day->isToday()])
                        title="{{ $r ? $r->status_label.($r->check_in ? ' · datang '.substr($r->check_in, 0, 5) : '') : '' }}">
                        <span class="font-semibold">{{ $day->day }}</span>
                        @if ($r)<span class="text-[10px]">{{ $r->status }}</span>@endif
                    </div>
                @endfor
            </div>
        </x-card>

        <x-card title="Riwayat pengajuan" :padding="false">
            <ul class="divide-y divide-slate-100">
                @forelse ($requests as $r)
                    <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                        <span><span class="block font-semibold">{{ $r->type_label }} · {{ tanggal($r->start_date, 'd M') }}{{ $r->end_date->ne($r->start_date) ? '–'.tanggal($r->end_date, 'd M') : '' }}</span><span class="text-slate-500">{{ \Illuminate\Support\Str::limit($r->reason, 40) }}</span></span>
                        <x-badge :color="['pending' => 'amber', 'approved' => 'emerald', 'rejected' => 'rose'][$r->status]">{{ ['pending' => 'Menunggu', 'approved' => 'Dikonfirmasi', 'rejected' => 'Ditolak'][$r->status] }}</x-badge>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-slate-500">Belum ada pengajuan.</li>
                @endforelse
            </ul>
        </x-card>
    </div>

    <x-modal wire:model="showForm" title="Ajukan izin / sakit">
        <form wire:submit="save" id="pleave-form" class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2 grid grid-cols-2 gap-2">
                @foreach (['S' => 'Sakit', 'I' => 'Izin'] as $k => $l)
                    <label class="cursor-pointer"><input type="radio" wire:model="form.type" value="{{ $k }}" class="peer sr-only"><span class="block rounded-xl border border-slate-200 p-3 text-center font-semibold peer-checked:border-brand-500 peer-checked:bg-brand-50">{{ $l }}</span></label>
                @endforeach
            </div>
            <x-input label="Mulai" type="date" wire:model="form.start_date" />
            <x-input label="Sampai" type="date" wire:model="form.end_date" />
            <x-textarea label="Keterangan" wire:model="form.reason" rows="3" placeholder="Contoh: demam sejak semalam" class="sm:col-span-2" />
            <x-file-input label="Lampiran (opsional)" wire:model="attachment" hint="Surat dokter atau keterangan lain" class="sm:col-span-2" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="pleave-form" icon="send" wire:target="save,attachment">Kirim</x-button></x-slot:footer>
    </x-modal>
</div>
