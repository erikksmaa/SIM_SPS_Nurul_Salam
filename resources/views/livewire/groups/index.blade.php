<div>
    <x-page-header title="Kelompok belajar" subtitle="Kapasitas, guru pengampu, dan rasio guru : anak.">
        @can('kelompok.kelola')<x-button icon="plus" wire:click="create">Kelompok baru</x-button>@endcan
    </x-page-header>

    @if ($unassigned && auth()->user()->can('kelompok.kelola'))
        <x-alert type="warning" class="mb-6">{{ $unassigned }} peserta didik aktif belum ditempatkan di kelompok. Buka salah satu kelompok lalu pilih <strong>Tambah anak</strong>.</x-alert>
    @endif

    @php $tones = ['emerald' => 'bg-brand-600', 'sky' => 'bg-langit', 'amber' => 'bg-mentari', 'pink' => 'bg-jambu', 'violet' => 'bg-violet-500']; @endphp
    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($groups as $group)
            @php $pct = $group->capacity ? min(100, round($group->students_count / $group->capacity * 100)) : 0; $ratio = $group->teacher_count ? round($group->students_count / $group->teacher_count, 1) : null; @endphp
            <div @class(['card overflow-hidden', 'opacity-60' => ! $group->is_active])>
                <div class="h-2 {{ $tones[$group->color] ?? 'bg-brand-600' }}"></div>
                <div class="p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <a href="{{ route('groups.show', $group) }}" wire:navigate class="font-display text-xl font-semibold hover:text-brand-700">{{ $group->name }}</a>
                            <p class="text-sm text-slate-500">{{ $group->program }} · {{ $group->age_range }} · {{ $group->room ?? 'Ruang belum diatur' }}</p>
                        </div>
                        @can('kelompok.kelola')<button type="button" class="btn-icon" wire:click="edit({{ $group->id }})" aria-label="Ubah"><x-icon name="pencil" class="size-4" /></button>@endcan
                    </div>

                    <div class="mt-5">
                        <div class="flex justify-between text-sm"><span class="text-slate-500">Terisi</span><span class="font-semibold">{{ $group->students_count }} / {{ $group->capacity }}</span></div>
                        <div class="mt-1.5 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full {{ $pct >= 100 ? 'bg-rose-500' : ($pct >= 85 ? 'bg-mentari' : 'bg-brand-500') }}" style="width: {{ $pct }}%"></div></div>
                    </div>

                    <dl class="mt-5 grid grid-cols-2 gap-4 text-sm">
                        <x-info label="Guru utama">{{ $group->homeroomTeacher?->name }}</x-info>
                        <x-info label="Pendamping">{{ $group->assistantTeacher?->name }}</x-info>
                        <x-info label="Rasio guru : anak">
                            @if ($ratio)<span @class(['text-rose-600' => $ratio > 15])>1 : {{ $ratio }}</span>@endif
                        </x-info>
                    </dl>
                    <a href="{{ route('groups.show', $group) }}" wire:navigate class="btn btn-secondary btn-sm mt-5 w-full">Lihat anggota</a>
                </div>
            </div>
        @empty
            <x-card class="md:col-span-3"><x-empty icon="users-round" title="Belum ada kelompok" /></x-card>
        @endforelse
    </div>

    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah kelompok' : 'Kelompok baru'">
        <form wire:submit="save" id="group-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Nama kelompok" wire:model="form.name" required />
            <x-select label="Program" wire:model="form.program" :options="['KB' => 'Kelompok Bermain', 'TK' => 'TK / Kelompok A–B', 'SPS' => 'SPS']" />
            <x-input label="Usia min (tahun)" type="number" wire:model="form.age_min" />
            <x-input label="Usia maks (tahun)" type="number" wire:model="form.age_max" />
            <x-input label="Kapasitas" type="number" wire:model="form.capacity" required />
            <x-input label="Ruang belajar" wire:model="form.room" />
            <x-select label="Guru utama" wire:model="form.homeroom_teacher_id" :options="$teachers" placeholder="Pilih guru" />
            <x-select label="Guru pendamping" wire:model="form.assistant_teacher_id" :options="$teachers" placeholder="Tidak ada" />
            <x-select label="Warna penanda" wire:model="form.color" :options="['emerald' => 'Hijau', 'sky' => 'Biru', 'amber' => 'Kuning', 'pink' => 'Merah muda', 'violet' => 'Ungu']" />
            <x-checkbox wire:model="form.is_active" label="Kelompok aktif" class="self-end pb-2" />
            <x-textarea label="Deskripsi untuk website (opsional)" wire:model="form.public_description" rows="2" hint="Tampil di kartu kelas pada beranda & halaman pembelajaran. Warna panel mengikuti warna penanda." class="sm:col-span-2" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="group-form" wire:target="save">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
