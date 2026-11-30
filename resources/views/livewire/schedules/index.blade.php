<div>
    <x-page-header title="Jadwal harian" subtitle="Jadwal mingguan per kelompok, ruang, dan guru. Sistem menolak jadwal yang bentrok ruang, kelompok, atau gurunya.">
        @if ($canManage)
            <x-button variant="secondary" icon="repeat" wire:click="openCopy">Salin hari</x-button>
            <x-button icon="plus" wire:click="create">Tambah jadwal</x-button>
        @endif
    </x-page-header>

    @if ($conflictIds->isNotEmpty())
        <x-alert type="warning" class="mb-6">{{ $conflictIds->count() }} jadwal saling bentrok (ditandai merah). Ubah jam atau ruangnya agar tidak tumpang tindih.</x-alert>
    @endif

    <x-card :padding="false">
        <x-slot:actions>
            <x-select wire:model.live="view" :options="['kelompok' => 'Per kelompok', 'ruang' => 'Per ruang', 'guru' => 'Per guru']" class="w-40" />
            @if ($view === 'ruang')
                <x-select wire:model.live="filter" :options="$rooms" placeholder="Semua ruang" class="w-48" />
            @elseif ($view === 'guru')
                <x-select wire:model.live="filter" :options="$teachers" placeholder="Semua guru" class="w-48" />
            @else
                <x-select wire:model.live="filter" :options="$groups" placeholder="Semua kelompok" class="w-48" />
            @endif
        </x-slot:actions>

        <div class="grid gap-px bg-slate-100 sm:grid-cols-2 xl:grid-cols-6" wire:loading.class="opacity-50">
            @foreach (\App\Models\Schedule::DAYS as $day => $dayName)
                <div class="bg-white p-4" wire:key="day-{{ $day }}">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 @class(['font-display font-semibold', 'text-brand-700' => now()->dayOfWeekIso === $day])>{{ $dayName }}</h3>
                        @if ($canManage)
                            <button type="button" class="btn-icon" wire:click="create({{ $day }})" title="Tambah jadwal {{ $dayName }}"><x-icon name="plus" class="size-4" /></button>
                        @endif
                    </div>
                    <ul class="space-y-2">
                        @forelse ($byDay[$day] ?? [] as $s)
                            @php $clash = $conflictIds->contains($s->id); @endphp
                            <li wire:key="s-{{ $s->id }}">
                                <button type="button" @if ($canManage) wire:click="edit({{ $s->id }})" @endif
                                    @class(['w-full rounded-xl border px-3 py-2 text-left text-sm transition', 'border-rose-300 bg-rose-50' => $clash, 'border-slate-200 hover:border-brand-300' => ! $clash, 'cursor-default' => ! $canManage])>
                                    <span class="block font-mono text-xs text-slate-500">{{ $s->time_range }}</span>
                                    <span class="block font-semibold text-tinta">{{ $s->title }}</span>
                                    <span class="block text-xs text-slate-500">{{ $s->classGroup?->name ?? 'Semua kelompok' }} · {{ $s->room }}</span>
                                    @if ($s->teacher)<span class="block text-xs text-slate-400">{{ $s->teacher->name }}</span>@endif
                                    @if ($clash)<span class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-rose-600"><x-icon name="triangle-alert" class="size-3" /> Bentrok</span>@endif
                                </button>
                            </li>
                        @empty
                            <li class="rounded-xl border border-dashed border-slate-200 px-3 py-4 text-center text-xs text-slate-400">Belum ada jadwal</li>
                        @endforelse
                    </ul>
                </div>
            @endforeach
        </div>
    </x-card>

    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah jadwal' : 'Tambah jadwal'" max-width="max-w-2xl">
        <form wire:submit="save" id="schedule-form" class="grid gap-4 sm:grid-cols-3">
            <x-select label="Hari" wire:model.live="form.day_of_week" :options="\App\Models\Schedule::DAYS" />
            <x-input label="Mulai" type="time" wire:model.live.debounce.500ms="form.start_time" />
            <x-input label="Selesai" type="time" wire:model.live.debounce.500ms="form.end_time" />
            <x-input label="Kegiatan" wire:model="form.title" required class="sm:col-span-3" placeholder="mis. Penyambutan & doa pagi, Main sentra balok, Makan bersama" />
            <x-select label="Kelompok" wire:model.live="form.class_group_id" :options="$groups" placeholder="Semua kelompok" />
            <x-input label="Ruang" wire:model.live.debounce.500ms="form.room" list="room-list" required />
            <datalist id="room-list">@foreach ($rooms as $r)<option value="{{ $r }}"></option>@endforeach</datalist>
            <x-select label="Guru" wire:model.live="form.teacher_id" :options="$teachers" placeholder="—" />
            <x-input label="Catatan" wire:model="form.note" class="sm:col-span-3" />
        </form>
        @if ($previewConflicts->isNotEmpty())
            <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
                <p class="flex items-center gap-1.5 font-semibold"><x-icon name="triangle-alert" class="size-4" /> Jadwal ini bentrok dengan:</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($previewConflicts as $c)
                        <li>{{ $c['schedule']->title }} · {{ $c['schedule']->time_range }} — sama {{ implode(', ', $c['reasons']) }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <x-slot:footer>
            @if ($editingId)
                <x-button variant="secondary" icon="trash-2" class="mr-auto" wire:click="delete({{ $editingId }})" wire:confirm="Hapus jadwal ini?">Hapus</x-button>
            @endif
            <x-button variant="secondary" x-on:click="open = false">Batal</x-button>
            <x-button type="submit" form="schedule-form" icon="save" wire:target="save">Simpan</x-button>
        </x-slot:footer>
    </x-modal>

    <x-modal wire:model="showCopy" title="Salin jadwal ke hari lain">
        <form wire:submit="copyDay" id="copy-form" class="grid gap-4">
            <x-select label="Salin dari hari" wire:model="copy.from" :options="\App\Models\Schedule::DAYS" hint="Mengikuti filter yang sedang dipilih (kelompok/ruang/guru)." />
            <div>
                <span class="form-label">Ke hari</span>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (\App\Models\Schedule::DAYS as $d => $n)
                        <x-checkbox wire:model="copy.to" value="{{ $d }}" :label="$n" />
                    @endforeach
                </div>
                @error('copy.to')<p class="form-error">{{ $message }}</p>@enderror
            </div>
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="copy-form" icon="repeat" wire:target="copyDay">Salin</x-button></x-slot:footer>
    </x-modal>
</div>
