<div>
    <x-page-header title="Prestasi" subtitle="Tampil di website pada halaman Profil › Prestasi (linimasa, terbaru di atas).">
        <x-button variant="secondary" icon="external-link" :href="route('profile.achievements')" target="_blank">Lihat di website</x-button>
        @if ($canManage)<x-button icon="plus" wire:click="create">Tambah prestasi</x-button>@endif
    </x-page-header>

    <x-card :padding="false">
        <x-table.toolbar :table="$table" />
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <x-table.th-sort :table="$table" column="title">Prestasi</x-table.th-sort>
                        <x-table.th-sort :table="$table" column="year">Tahun</x-table.th-sort>
                        <th>Tingkat</th>
                        <th>Website</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($achievements as $achievement)
                        <tr wire:key="a-{{ $achievement->id }}">
                            <td>
                                <div class="flex items-center gap-3">
                                    @if ($achievement->photo)
                                        <img src="{{ $achievement->photo_thumb_url }}" alt="" class="size-11 rounded-xl object-cover">
                                    @else
                                        <span class="flex size-11 items-center justify-center rounded-xl bg-mentari-soft text-amber-700"><x-icon name="trophy" class="size-5" /></span>
                                    @endif
                                    <span class="min-w-0"><span class="block font-semibold text-tinta">{{ $achievement->title }}</span><span class="text-xs text-slate-500">{{ $achievement->achiever }}</span></span>
                                </div>
                            </td>
                            <td>{{ $achievement->year }}</td>
                            <td>{{ $achievement->level_label }}</td>
                            <td>
                                @if ($canManage)
                                    <button type="button" wire:click="togglePublished({{ $achievement->id }})" class="inline-flex items-center gap-1.5 text-sm font-semibold {{ $achievement->is_published ? 'text-emerald-700' : 'text-slate-400' }}">
                                        <x-icon :name="$achievement->is_published ? 'eye' : 'eye-off'" class="size-4" /> {{ $achievement->is_published ? 'Tampil' : 'Disembunyikan' }}
                                    </button>
                                @else
                                    {{ $achievement->is_published ? 'Tampil' : 'Disembunyikan' }}
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                @if ($canManage)<button type="button" class="btn-icon" wire:click="edit({{ $achievement->id }})" title="Ubah"><x-icon name="pencil" class="size-4" /></button>@endif
                                @if ($canDelete)<button type="button" class="btn-icon hover:text-rose-600" wire:click="delete({{ $achievement->id }})" wire:confirm="Hapus prestasi ini?" title="Hapus"><x-icon name="trash-2" class="size-4" /></button>@endif
                            </td>
                        </tr>
                    @empty
                        <x-table.empty :table="$table" colspan="5" icon="trophy" title="Belum ada prestasi" text="Catat lomba, penghargaan, dan pencapaian anak, guru, atau sekolah." />
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-table.footer :rows="$achievements" />
    </x-card>

    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah prestasi' : 'Tambah prestasi'" max-width="max-w-2xl">
        <form wire:submit="save" id="achievement-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Judul prestasi" wire:model="form.title" placeholder="mis. Juara 1 Lomba Mewarnai" class="sm:col-span-2" required />
            <x-input label="Tahun" type="number" wire:model="form.year" />
            <x-select label="Tingkat" wire:model="form.level" :options="\App\Models\Achievement::LEVELS" />
            <x-input label="Peraih" wire:model="form.achiever" placeholder="Nama panggilan anak + kelompok, nama tim, guru, atau sekolah" hint="Untuk anak, cukup nama panggilan — hindari nama lengkap." class="sm:col-span-2" />
            <x-textarea label="Deskripsi" wire:model="form.description" rows="3" class="sm:col-span-2" />
            <x-file-input label="Foto" wire:model="photo" accept="image/*" :file="$photo" hint="Pastikan wali anak di foto mengizinkan publikasi." class="sm:col-span-2" />
            <x-checkbox wire:model="form.is_published" label="Tampilkan di website" class="sm:col-span-2" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="achievement-form" wire:target="save,photo">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
