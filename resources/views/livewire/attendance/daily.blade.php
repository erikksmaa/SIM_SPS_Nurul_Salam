<div>
    <x-page-header title="Presensi harian" :subtitle="$group ? $group->name.' · '.tanggal($date, 'l, d F Y') : null">
        <x-select wire:model.live="groupId" class="w-48">
            @foreach ($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach
        </x-select>
        <x-input type="date" wire:model.live="date" max="{{ today()->toDateString() }}" class="w-44" />
    </x-page-header>

    @if (! $group)
        <x-card><x-empty icon="users-round" title="Anda belum mengampu kelompok" text="Minta TU menugaskan Anda sebagai guru utama atau pendamping di menu Kelompok Belajar." /></x-card>
    @else
        @if ($pendingLeaves)
            <x-alert type="info" icon="mail-question" class="mb-5">
                Ada {{ $pendingLeaves }} pengajuan izin/sakit dari wali yang menunggu konfirmasi. <a href="{{ route('attendance.leaves') }}" wire:navigate class="font-semibold underline">Tinjau sekarang</a>
            </x-alert>
        @endif

        <div class="mb-5 flex flex-wrap items-center gap-3">
            <x-button variant="secondary" icon="check-check" wire:click="markAllPresent">Tandai semua hadir</x-button>
            <div class="flex flex-wrap gap-2 text-sm">
                @foreach (\App\Models\Attendance::STATUSES as $code => [$label, $color])
                    <x-badge :color="$color">{{ $label }}: {{ $summary[$code] ?? 0 }}</x-badge>
                @endforeach
                @if ($summary[''] ?? 0)<x-badge>Belum diisi: {{ $summary[''] }}</x-badge>@endif
            </div>
            @if ($alreadySaved)<x-badge color="brand" class="ml-auto"><x-icon name="circle-check" class="size-3.5" /> Sudah tersimpan</x-badge>@endif
        </div>

        <form wire:submit="save">
            <div class="grid gap-3 md:grid-cols-2 2xl:grid-cols-3">
                @foreach ($students as $id => $s)
                    @php $row = $rows[$id] ?? null; @endphp
                    @if ($row)
                        <div wire:key="row-{{ $id }}" @class(['card p-4 transition', 'ring-2 ring-rose-200' => $row['status'] === 'A'])>
                            <div class="flex items-center gap-3">
                                <x-avatar :name="$s->name" :src="$s->photo_thumb_url" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold">{{ $s->nickname ?: $s->name }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ $s->name }}</p>
                                </div>
                            </div>
                            <div class="mt-3 grid grid-cols-4 gap-1.5">
                                @foreach (\App\Models\Attendance::STATUSES as $code => [$label, $color])
                                    @php
                                        $active = [
                                            'H' => 'bg-emerald-600 text-white ring-emerald-600', 'S' => 'bg-amber-500 text-white ring-amber-500',
                                            'I' => 'bg-sky-600 text-white ring-sky-600', 'A' => 'bg-rose-600 text-white ring-rose-600',
                                        ][$code];
                                    @endphp
                                    <button type="button" wire:click="setStatus({{ $id }}, '{{ $code }}')"
                                        @class(['rounded-lg py-1.5 text-xs font-bold ring-1 transition', $active => $row['status'] === $code, 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50' => $row['status'] !== $code])>
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </div>
                            @if ($row['status'] === 'H')
                                <div class="mt-3 grid grid-cols-2 gap-2">
                                    <label class="text-xs text-slate-500">Datang<input type="time" wire:model="rows.{{ $id }}.check_in" class="form-control mt-1 py-1.5"></label>
                                    <label class="text-xs text-slate-500">Pulang<input type="time" wire:model="rows.{{ $id }}.check_out" class="form-control mt-1 py-1.5"></label>
                                </div>
                            @endif
                            <input type="text" wire:model="rows.{{ $id }}.note" placeholder="Catatan (opsional)" class="form-control mt-2 py-1.5 text-xs">
                        </div>
                    @endif
                @endforeach
            </div>

            @error('rows.*.status')<p class="form-error mt-3">{{ $message }}</p>@enderror

            <div class="sticky bottom-4 mt-6 flex flex-wrap items-end justify-end gap-3 rounded-2xl bg-white/90 p-3 shadow-lg ring-1 ring-slate-100 backdrop-blur">
                @if ($alreadySaved)
                    <x-input wire:model="correctionReason" placeholder="Alasan koreksi presensi" class="w-full sm:w-80" />
                @endif
                <x-button type="submit" icon="save" wire:target="save">Simpan presensi</x-button>
            </div>
        </form>
    @endif
</div>
