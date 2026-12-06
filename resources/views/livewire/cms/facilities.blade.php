<div>
    <x-page-header title="Sarana & fasilitas" subtitle="Tampil di website pada halaman Profil › Sarana & fasilitas, dikelompokkan per jenis.">
        <x-button variant="secondary" icon="external-link" :href="route('profile.facilities')" target="_blank">Lihat di website</x-button>
        @if ($canManage)<x-button icon="plus" wire:click="create">Tambah fasilitas</x-button>@endif
    </x-page-header>

    <x-card :padding="false">
        <x-table.toolbar :table="$table" />
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <x-table.th-sort :table="$table" column="name">Fasilitas</x-table.th-sort>
                        <th>Kelompok</th>
                        <x-table.th-sort :table="$table" column="units">Unit</x-table.th-sort>
                        <th>Kondisi</th>
                        <x-table.th-sort :table="$table" column="sort">Urutan</x-table.th-sort>
                        <th>Website</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($facilities as $facility)
                        <tr wire:key="f-{{ $facility->id }}">
                            <td>
                                <div class="flex items-center gap-3">
                                    @if ($facility->photo)
                                        <img src="{{ $facility->photo_thumb_url }}" alt="" class="size-11 rounded-xl object-cover">
                                    @else
                                        <span class="flex size-11 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-icon :name="\App\Models\Facility::GROUPS[$facility->group][1] ?? 'blocks'" class="size-5" /></span>
                                    @endif
                                    <span class="min-w-0"><span class="block font-semibold text-tinta">{{ $facility->name }}</span><span class="line-clamp-1 text-xs text-slate-500">{{ $facility->description }}</span></span>
                                </div>
                            </td>
                            <td>{{ \App\Models\Facility::GROUPS[$facility->group][0] ?? $facility->group }}</td>
                            <td>{{ $facility->units }}</td>
                            <td><x-badge :color="['baik' => 'emerald', 'rusak_ringan' => 'amber', 'rusak_berat' => 'rose'][$facility->condition] ?? 'slate'">{{ $facility->condition_label }}</x-badge></td>
                            <td>{{ $facility->sort }}</td>
                            <td>
                                @if ($canManage)
                                    <button type="button" wire:click="togglePublished({{ $facility->id }})" class="inline-flex items-center gap-1.5 text-sm font-semibold {{ $facility->is_published ? 'text-emerald-700' : 'text-slate-400' }}">
                                        <x-icon :name="$facility->is_published ? 'eye' : 'eye-off'" class="size-4" /> {{ $facility->is_published ? 'Tampil' : 'Disembunyikan' }}
                                    </button>
                                @else
                                    {{ $facility->is_published ? 'Tampil' : 'Disembunyikan' }}
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                @if ($canManage)<button type="button" class="btn-icon" wire:click="edit({{ $facility->id }})" title="Ubah"><x-icon name="pencil" class="size-4" /></button>@endif
                                @if ($canDelete)<button type="button" class="btn-icon hover:text-rose-600" wire:click="delete({{ $facility->id }})" wire:confirm="Hapus fasilitas {{ $facility->name }}?" title="Hapus"><x-icon name="trash-2" class="size-4" /></button>@endif
                            </td>
                        </tr>
                    @empty
                        <x-table.empty :table="$table" colspan="7" icon="building-2" title="Belum ada fasilitas" text="Tambahkan ruang kelas, area bermain, dan sarana lain sekolah." />
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-table.footer :rows="$facilities" />
    </x-card>

    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah fasilitas' : 'Tambah fasilitas'" max-width="max-w-2xl">
        <form wire:submit="save" id="facility-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Nama" wire:model="form.name" class="sm:col-span-2" required />
            <x-select label="Kelompok" wire:model="form.group" :options="collect(\App\Models\Facility::GROUPS)->map(fn ($g) => $g[0])" />
            <x-select label="Kondisi" wire:model="form.condition" :options="\App\Models\Facility::CONDITIONS" />
            <x-input label="Jumlah unit" type="number" min="0" wire:model="form.units" />
            <x-input label="Urutan tampil" type="number" min="0" wire:model="form.sort" hint="Angka kecil tampil lebih dulu" />
            <x-textarea label="Deskripsi" wire:model="form.description" rows="3" class="sm:col-span-2" />
            <x-file-input label="Foto" wire:model="photo" accept="image/*" :file="$photo" hint="JPG/PNG/WebP, maks. 4 MB. Otomatis dikecilkan & dibuang metadatanya." class="sm:col-span-2" />
            <x-checkbox wire:model="form.is_published" label="Tampilkan di website" class="sm:col-span-2" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="facility-form" wire:target="save,photo">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
