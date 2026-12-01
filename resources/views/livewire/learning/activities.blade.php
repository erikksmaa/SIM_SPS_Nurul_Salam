<div>
    <x-page-header title="Kegiatan & jurnal" subtitle="Catat kegiatan bermain, refleksi, dan saran kegiatan di rumah untuk wali.">
        @if ($canWrite)<x-button icon="plus" wire:click="create">Catat kegiatan</x-button>@endif
    </x-page-header>

    <x-card :padding="false" class="mb-5">
        <x-table.toolbar :table="$table" sort-menu :bordered="false" />
    </x-card>

    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($activities as $a)
            <article class="card overflow-hidden" wire:key="a-{{ $a->id }}">
                @if ($a->photo_url)
                    <img src="{{ $a->photo_thumb_url }}" alt="" class="aspect-[16/10] w-full object-cover" loading="lazy">
                @endif
                <div class="p-5">
                    <div class="flex items-center justify-between gap-2">
                        <x-badge :color="$a->category_color">{{ $a->category_label }}</x-badge>
                        <span class="text-xs text-slate-500">{{ tanggal($a->date, 'D, d M Y') }}</span>
                    </div>
                    <h3 class="mt-3 font-display text-lg font-semibold">{{ $a->title }}</h3>
                    <p class="mt-1 line-clamp-3 text-sm text-slate-600">{{ $a->description }}</p>
                    @if ($a->reflection)
                        <p class="mt-3 rounded-xl bg-slate-50 p-3 text-xs text-slate-600"><span class="font-semibold text-slate-700">Refleksi:</span> {{ $a->reflection }}</p>
                    @endif
                    <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500">
                        <span>{{ $a->teacher?->name }} · @if ($a->is_published)<span class="text-brand-700">Terbit ke wali</span>@else Draf @endif</span>
                        @if ($canWrite)
                            <span class="flex gap-1">
                                <button type="button" class="btn-icon size-8" wire:click="edit({{ $a->id }})" aria-label="Ubah"><x-icon name="pencil" class="size-4" /></button>
                                <button type="button" class="btn-icon size-8 hover:text-rose-600" wire:click="delete({{ $a->id }})" wire:confirm="Hapus kegiatan ini?" aria-label="Hapus"><x-icon name="trash-2" class="size-4" /></button>
                            </span>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <x-card class="md:col-span-3"><x-table.empty :table="$table" :row="false" icon="palette" title="Belum ada kegiatan dicatat" text="Kegiatan yang diterbitkan akan langsung tampil di portal orang tua." /></x-card>
        @endforelse
    </div>
    @if ($activities->total())<x-card :padding="false" class="mt-6"><x-table.footer :rows="$activities" :bordered="false" /></x-card>@endif

    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah kegiatan' : 'Catat kegiatan'" max-width="max-w-2xl">
        <form wire:submit="save" id="activity-form" class="grid gap-4 sm:grid-cols-2">
            <x-select label="Kelompok" wire:model="form.class_group_id">@foreach ($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</x-select>
            <x-input label="Tanggal" type="date" wire:model="form.date" />
            <x-input label="Judul kegiatan" wire:model="form.title" class="sm:col-span-2" required />
            <x-select label="Kategori" wire:model="form.category" :options="collect(\App\Models\DailyActivity::CATEGORIES)->map(fn ($c) => $c[0])->all()" class="sm:col-span-2" />
            <x-textarea label="Deskripsi & keterlibatan anak" wire:model="form.description" rows="3" class="sm:col-span-2" required />
            <x-file-input label="Foto dokumentasi" wire:model="photo" accept="image/*" hint="Pastikan wali anak di foto mengizinkan publikasi" class="sm:col-span-2" :file="$photo" />
            <x-textarea label="Refleksi guru" wire:model="form.reflection" rows="2" />
            <x-textarea label="Kendala" wire:model="form.obstacles" rows="2" />
            <x-textarea label="Tindak lanjut" wire:model="form.follow_up" rows="2" />
            <x-textarea label="Saran kegiatan di rumah" wire:model="form.home_activity" rows="2" />
            <x-checkbox wire:model="form.is_published" label="Terbitkan ke portal orang tua" class="sm:col-span-2" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="activity-form" wire:target="save,photo">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
