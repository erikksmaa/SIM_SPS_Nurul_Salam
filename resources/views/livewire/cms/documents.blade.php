<div>
    <x-page-header title="Dokumen sekolah" subtitle="Dokumen yang boleh diunduh umum dari website. Arsip internal tetap di menu Arsip Digital.">
        <x-button variant="secondary" icon="external-link" :href="route('site.documents')" target="_blank">Lihat di website</x-button>
        @if ($canManage)<x-button icon="plus" wire:click="create">Tambah dokumen</x-button>@endif
    </x-page-header>

    <x-card :padding="false">
        <x-table.toolbar :table="$table" />
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <x-table.th-sort :table="$table" column="title">Dokumen</x-table.th-sort>
                        <th>Kategori</th>
                        <x-table.th-sort :table="$table" column="download_count">Diunduh</x-table.th-sort>
                        <x-table.th-sort :table="$table" column="updated_at">Diperbarui</x-table.th-sort>
                        <th>Website</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($documents as $document)
                        <tr wire:key="d-{{ $document->id }}">
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="flex size-10 items-center justify-center rounded-xl bg-rose-50 text-xs font-bold text-rose-600 uppercase">{{ \Illuminate\Support\Str::limit($document->extension, 4, '') }}</span>
                                    <span class="min-w-0"><span class="block font-semibold text-tinta">{{ $document->title }}</span><span class="text-xs text-slate-500">{{ $document->file_name }} · {{ number_format($document->size / 1024, 0, ',', '.') }} KB</span></span>
                                </div>
                            </td>
                            <td>{{ $document->category }}</td>
                            <td>{{ $document->download_count }}×</td>
                            <td class="text-sm text-slate-500">{{ tanggal($document->updated_at, 'd M Y') }}</td>
                            <td>
                                @if ($canManage)
                                    <button type="button" wire:click="togglePublished({{ $document->id }})" class="inline-flex items-center gap-1.5 text-sm font-semibold {{ $document->is_published ? 'text-emerald-700' : 'text-slate-400' }}">
                                        <x-icon :name="$document->is_published ? 'eye' : 'eye-off'" class="size-4" /> {{ $document->is_published ? 'Tampil' : 'Disembunyikan' }}
                                    </button>
                                @else
                                    {{ $document->is_published ? 'Tampil' : 'Disembunyikan' }}
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                @if ($canManage)<button type="button" class="btn-icon" wire:click="edit({{ $document->id }})" title="Ubah"><x-icon name="pencil" class="size-4" /></button>@endif
                                @if ($canDelete)<button type="button" class="btn-icon hover:text-rose-600" wire:click="delete({{ $document->id }})" wire:confirm="Hapus dokumen {{ $document->title }}?" title="Hapus"><x-icon name="trash-2" class="size-4" /></button>@endif
                            </td>
                        </tr>
                    @empty
                        <x-table.empty :table="$table" colspan="6" icon="file-text" title="Belum ada dokumen" text="Unggah KOSP, kalender pendidikan, SOP, tata tertib, dan formulir." />
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-table.footer :rows="$documents" />
    </x-card>

    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah dokumen' : 'Tambah dokumen'" max-width="max-w-2xl">
        <form wire:submit="save" id="document-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Judul" wire:model="form.title" class="sm:col-span-2" required />
            <x-select label="Kategori" wire:model="form.category" :options="array_combine(\App\Models\PublicDocument::CATEGORIES, \App\Models\PublicDocument::CATEGORIES)" />
            <x-input label="Urutan tampil" type="number" min="0" wire:model="form.sort" />
            <x-textarea label="Keterangan (opsional)" wire:model="form.description" rows="2" class="sm:col-span-2" />
            <x-file-input :label="$editingId ? 'Ganti berkas (opsional)' : 'Berkas'" wire:model="file" :file="$file" hint="PDF disarankan. Maks. 10 MB. Jangan unggah dokumen berisi data pribadi anak/orang tua." class="sm:col-span-2" />
            <x-checkbox wire:model="form.is_published" label="Tampilkan di website" class="sm:col-span-2" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="document-form" wire:target="save,file">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
