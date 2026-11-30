<div>
    <x-page-header :title="$group->name" :subtitle="$group->program.' · '.$group->age_range.' · '.$students->count().' dari '.$group->capacity.' anak'" :back="route('groups.index')">
        @can('kelola-kelompok')<x-button icon="user-plus" wire:click="$set('showAdd', true)">Tambah anak</x-button>@endcan
        @if (auth()->user()->hasRole('guru'))<x-button variant="secondary" icon="calendar-check" href="{{ route('attendance.daily', ['kelompok' => $group->id]) }}" wire:navigate>Isi presensi</x-button>@endif
    </x-page-header>

    @can('kelola-kelompok')
        @if (count($selected))
            <div class="card mb-4 flex flex-wrap items-center gap-3 p-4">
                <span class="text-sm font-semibold">{{ count($selected) }} anak dipilih</span>
                <x-select wire:model="targetGroup" :options="$otherGroups" placeholder="Pindah / naik ke..." class="w-56" />
                <x-button size="sm" icon="arrow-right-left" wire:click="moveSelected">Pindahkan</x-button>
                <x-button size="sm" variant="warning" icon="graduation-cap" wire:click="graduateSelected" wire:confirm="Nyatakan anak terpilih lulus?">Luluskan</x-button>
                @error('targetGroup')<p class="form-error w-full">{{ $message }}</p>@enderror
            </div>
        @endif
    @endcan

    <x-card :padding="false">
        <table class="table">
            <thead><tr>@can('kelola-kelompok')<th class="w-10"></th>@endcan<th>Nama</th><th>NIS</th><th>Usia</th><th>Catatan kesehatan</th></tr></thead>
            <tbody>
                @forelse ($students as $s)
                    <tr wire:key="s-{{ $s->id }}">
                        @can('kelola-kelompok')<td><input type="checkbox" value="{{ $s->id }}" wire:model.live="selected" class="size-4 accent-brand-700"></td>@endcan
                        <td><a href="{{ route('students.show', $s) }}" wire:navigate class="flex items-center gap-3 font-semibold hover:text-brand-700"><x-avatar :name="$s->name" :src="$s->photo_url" size="size-8" /> {{ $s->name }}</a></td>
                        <td class="font-mono text-xs">{{ $s->nis }}</td>
                        <td>{{ $s->age }}</td>
                        <td>@if ($s->allergies)<x-badge color="rose">Alergi {{ $s->allergies }}</x-badge>@else<span class="text-slate-400">—</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty icon="users-round" title="Kelompok masih kosong" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>

    <x-modal wire:model="showAdd" title="Tambah anak ke {{ $group->name }}" max-width="max-w-xl">
        <x-search wire:model.live.debounce.300ms="addSearch" placeholder="Cari nama..." />
        <ul class="mt-4 max-h-80 divide-y divide-slate-100 overflow-y-auto">
            @forelse ($candidates as $c)
                <li wire:key="c-{{ $c->id }}">
                    <label class="flex cursor-pointer items-center gap-3 py-2.5">
                        <input type="checkbox" value="{{ $c->id }}" wire:model="toAdd" class="size-4 accent-brand-700">
                        <span class="flex-1"><span class="block font-semibold">{{ $c->name }}</span><span class="text-xs text-slate-500">{{ $c->age }} · {{ $c->classGroup?->name ?? 'Belum ada kelompok' }}</span></span>
                    </label>
                </li>
            @empty
                <li class="py-6 text-center text-sm text-slate-500">Tidak ada anak yang bisa ditambahkan.</li>
            @endforelse
        </ul>
        @error('toAdd')<p class="form-error">{{ $message }}</p>@enderror
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button wire:click="addStudents">Tempatkan</x-button></x-slot:footer>
    </x-modal>
</div>
