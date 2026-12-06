<div>
    <x-page-header title="Katalog kegiatan anak" subtitle="Tampil di website pada halaman Akademik › Kegiatan anak (tab harian, mingguan, bulanan, tahunan). Terpisah dari jurnal kegiatan guru.">
        <x-button variant="secondary" icon="external-link" :href="route('site.activities')" target="_blank">Lihat di website</x-button>
        @if ($canManage)<x-button icon="plus" wire:click="create">Tambah kegiatan</x-button>@endif
    </x-page-header>

    <x-card :padding="false">
        <x-table.toolbar :table="$table" />
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <x-table.th-sort :table="$table" column="title">Kegiatan</x-table.th-sort>
                        <th>Frekuensi</th>
                        <x-table.th-sort :table="$table" column="sort">Urutan</x-table.th-sort>
                        <th>Website</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($programs as $program)
                        <tr wire:key="sp-{{ $program->id }}">
                            <td>
                                <div class="flex items-center gap-3">
                                    @if ($program->photo)
                                        <img src="{{ $program->photo_thumb_url }}" alt="" class="size-11 rounded-xl object-cover">
                                    @else
                                        <span class="flex size-11 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-icon :name="\App\Models\SchoolProgram::FREQUENCIES[$program->frequency][1] ?? 'palette'" class="size-5" /></span>
                                    @endif
                                    <span class="min-w-0"><span class="block font-semibold text-tinta">{{ $program->title }}</span><span class="line-clamp-1 text-xs text-slate-500">{{ $program->description }}</span></span>
                                </div>
                            </td>
                            <td>{{ \App\Models\SchoolProgram::FREQUENCIES[$program->frequency][0] ?? $program->frequency }}</td>
                            <td>{{ $program->sort }}</td>
                            <td>
                                @if ($canManage)
                                    <button type="button" wire:click="togglePublished({{ $program->id }})" class="inline-flex items-center gap-1.5 text-sm font-semibold {{ $program->is_published ? 'text-emerald-700' : 'text-slate-400' }}">
                                        <x-icon :name="$program->is_published ? 'eye' : 'eye-off'" class="size-4" /> {{ $program->is_published ? 'Tampil' : 'Disembunyikan' }}
                                    </button>
                                @else
                                    {{ $program->is_published ? 'Tampil' : 'Disembunyikan' }}
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                @if ($canManage)<button type="button" class="btn-icon" wire:click="edit({{ $program->id }})" title="Ubah"><x-icon name="pencil" class="size-4" /></button>@endif
                                @if ($canDelete)<button type="button" class="btn-icon hover:text-rose-600" wire:click="delete({{ $program->id }})" wire:confirm="Hapus kegiatan {{ $program->title }}?" title="Hapus"><x-icon name="trash-2" class="size-4" /></button>@endif
                            </td>
                        </tr>
                    @empty
                        <x-table.empty :table="$table" colspan="5" icon="palette" title="Belum ada kegiatan" text="Tambahkan circle time, bermain, senam pagi, outing class, dan kegiatan rutin lain." />
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-table.footer :rows="$programs" />
    </x-card>

    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah kegiatan' : 'Tambah kegiatan'" max-width="max-w-2xl">
        <form wire:submit="save" id="program-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Nama kegiatan" wire:model="form.title" class="sm:col-span-2" required />
            <x-select label="Frekuensi" wire:model="form.frequency" :options="collect(\App\Models\SchoolProgram::FREQUENCIES)->map(fn ($f) => $f[0])" />
            <x-input label="Urutan tampil" type="number" min="0" wire:model="form.sort" />
            <x-textarea label="Deskripsi" wire:model="form.description" rows="3" class="sm:col-span-2" />
            <x-file-input label="Foto" wire:model="photo" accept="image/*" :file="$photo" hint="Pastikan wali anak di foto mengizinkan publikasi." class="sm:col-span-2" />
            <x-checkbox wire:model="form.is_published" label="Tampilkan di website" class="sm:col-span-2" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="program-form" wire:target="save,photo">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
