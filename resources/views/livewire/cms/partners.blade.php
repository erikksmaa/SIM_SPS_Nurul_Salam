<div>
    <x-page-header title="Mitra & CSR" subtitle="Tampil di website pada halaman Profil › Mitra & CSR dan strip mitra di beranda.">
        <x-button variant="secondary" icon="external-link" :href="route('profile.partners')" target="_blank">Lihat di website</x-button>
        @if ($canManage)<x-button icon="plus" wire:click="create">Tambah mitra</x-button>@endif
    </x-page-header>

    <x-card :padding="false">
        <x-table.toolbar :table="$table" />
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <x-table.th-sort :table="$table" column="name">Mitra</x-table.th-sort>
                        <th>Jenis kerja sama</th>
                        <th>Periode</th>
                        <x-table.th-sort :table="$table" column="sort">Urutan</x-table.th-sort>
                        <th>Website</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($partners as $partner)
                        <tr wire:key="p-{{ $partner->id }}">
                            <td>
                                <div class="flex items-center gap-3">
                                    @if ($partner->logo)
                                        <img src="{{ $partner->logo_thumb_url }}" alt="" class="size-11 rounded-xl bg-white object-contain p-1 ring-1 ring-slate-200">
                                    @else
                                        <span class="flex size-11 items-center justify-center rounded-xl bg-brand-50 text-xs font-bold text-brand-700">{{ initials($partner->name) }}</span>
                                    @endif
                                    <span class="min-w-0"><span class="block font-semibold text-tinta">{{ $partner->name }}</span>@if ($partner->url)<a href="{{ $partner->url }}" target="_blank" rel="noopener" class="text-xs text-brand-700 hover:underline">{{ parse_url($partner->url, PHP_URL_HOST) }}</a>@endif</span>
                                </div>
                            </td>
                            <td>{{ $partner->kind ?? '—' }}</td>
                            <td>{{ $partner->period ?? '—' }}</td>
                            <td>{{ $partner->sort }}</td>
                            <td>
                                @if ($canManage)
                                    <button type="button" wire:click="togglePublished({{ $partner->id }})" class="inline-flex items-center gap-1.5 text-sm font-semibold {{ $partner->is_published ? 'text-emerald-700' : 'text-slate-400' }}">
                                        <x-icon :name="$partner->is_published ? 'eye' : 'eye-off'" class="size-4" /> {{ $partner->is_published ? 'Tampil' : 'Disembunyikan' }}
                                    </button>
                                @else
                                    {{ $partner->is_published ? 'Tampil' : 'Disembunyikan' }}
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                @if ($canManage)<button type="button" class="btn-icon" wire:click="edit({{ $partner->id }})" title="Ubah"><x-icon name="pencil" class="size-4" /></button>@endif
                                @if ($canDelete)<button type="button" class="btn-icon hover:text-rose-600" wire:click="delete({{ $partner->id }})" wire:confirm="Hapus mitra {{ $partner->name }}?" title="Hapus"><x-icon name="trash-2" class="size-4" /></button>@endif
                            </td>
                        </tr>
                    @empty
                        <x-table.empty :table="$table" colspan="6" icon="heart-handshake" title="Belum ada mitra" text="Tambahkan puskesmas, organisasi, atau perusahaan yang bekerja sama dengan sekolah." />
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-table.footer :rows="$partners" />
    </x-card>

    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah mitra' : 'Tambah mitra'" max-width="max-w-2xl">
        <form wire:submit="save" id="partner-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Nama mitra" wire:model="form.name" class="sm:col-span-2" required />
            <x-input label="Jenis kerja sama" wire:model="form.kind" placeholder="mis. Pemeriksaan kesehatan anak" />
            <x-input label="Periode" wire:model="form.period" placeholder="mis. 2023 – sekarang" />
            <x-input label="Tautan situs (opsional)" type="url" wire:model="form.url" placeholder="https://..." />
            <x-input label="Urutan tampil" type="number" min="0" wire:model="form.sort" />
            <x-textarea label="Deskripsi" wire:model="form.description" rows="3" class="sm:col-span-2" />
            <x-file-input label="Logo" wire:model="logo" accept="image/*" :file="$logo" hint="PNG dengan latar transparan paling bagus, maks. 2 MB." class="sm:col-span-2" />
            <x-checkbox wire:model="form.is_published" label="Tampilkan di website" class="sm:col-span-2" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="partner-form" wire:target="save,logo">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
