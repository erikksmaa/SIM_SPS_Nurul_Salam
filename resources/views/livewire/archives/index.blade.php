<div>
    <x-page-header title="Arsip digital" subtitle="Semua dokumen sekolah di satu tempat. Surat keluar yang disahkan dan surat masuk otomatis terarsip di sini.">
        @if ($canManage)<x-button icon="upload" wire:click="create">Unggah dokumen</x-button>@endif
    </x-page-header>

    <div class="mb-6 flex flex-wrap gap-2">
        <button type="button" wire:click="$set('filter.kategori', '')" @class(['rounded-full px-3.5 py-1.5 text-sm font-semibold ring-1 ring-inset', 'bg-brand-700 text-white ring-brand-700' => $table->state['kategori'] === '', 'bg-white text-slate-600 ring-slate-200 hover:ring-brand-300' => $table->state['kategori'] !== ''])>
            Semua <span class="opacity-70">{{ $counts->sum() }}</span>
        </button>
        @foreach (\App\Models\Archive::CATEGORIES as $key => $label)
            <button type="button" wire:click="$set('filter.kategori', '{{ $key }}')" @class(['rounded-full px-3.5 py-1.5 text-sm font-semibold ring-1 ring-inset', 'bg-brand-700 text-white ring-brand-700' => $table->state['kategori'] === $key, 'bg-white text-slate-600 ring-slate-200 hover:ring-brand-300' => $table->state['kategori'] !== $key])>
                {{ $label }} <span class="opacity-70">{{ $counts[$key] ?? 0 }}</span>
            </button>
        @endforeach
    </div>

    <x-card :padding="false" :subtitle="$archives->total().' dokumen · '.number_format($totalSize / 1048576, 1, ',', '.').' MB'" title="Daftar arsip">
        <x-table.toolbar :table="$table" />
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <x-table.th-sort :table="$table" column="title">Dokumen</x-table.th-sort>
                        <th>Kategori</th>
                        <x-table.th-sort :table="$table" column="document_date">Tanggal</x-table.th-sort>
                        <th>Akses</th>
                        <x-table.th-sort :table="$table" column="created_at">Diunggah</x-table.th-sort>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($archives as $a)
                        <tr wire:key="a-{{ $a->id }}">
                            <td>
                                <div class="flex items-start gap-3">
                                    <span class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                                        <x-icon :name="str_contains((string) $a->mime, 'image') ? 'file-image' : (str_contains((string) $a->mime, 'sheet') || str_contains((string) $a->mime, 'csv') ? 'file-spreadsheet' : 'file-text')" class="size-4" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block font-semibold">{{ $a->title }}</span>
                                        @if ($a->description)<span class="block text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($a->description, 90) }}</span>@endif
                                        <span class="block text-xs text-slate-400">
                                            {{ $a->file_name ?? 'Dokumen sistem' }}{{ $a->size ? ' · '.$a->size_label : '' }}
                                            @if ($a->source_type)<x-badge color="brand" class="ml-1">otomatis</x-badge>@endif
                                        </span>
                                    </span>
                                </div>
                            </td>
                            <td class="text-sm">{{ $a->category_label }}</td>
                            <td class="whitespace-nowrap text-sm">{{ tanggal($a->document_date, 'd M Y') }}</td>
                            <td><x-badge :color="['semua_pegawai' => 'slate', 'pimpinan' => 'violet', 'keuangan' => 'amber'][$a->access] ?? 'slate'">{{ \App\Models\Archive::ACCESS[$a->access][0] ?? $a->access }}</x-badge></td>
                            <td class="text-sm text-slate-500">{{ $a->uploader?->name ?? '-' }}</td>
                            <td class="text-right whitespace-nowrap">
                                @if ($a->file_path)
                                    <a href="{{ route('files.show', ['type' => 'archive', 'id' => $a->id]) }}" target="_blank" class="btn-icon" title="Buka"><x-icon name="eye" class="size-4" /></a>
                                @endif
                                @if ($a->source_type === $letterClass && $a->source?->direction === 'out')
                                    <a href="{{ route('letters.print', $a->source_id) }}" target="_blank" class="btn-icon" title="Cetak surat"><x-icon name="printer" class="size-4" /></a>
                                @endif
                                @if ($canManage && ! $a->source_type && ($a->uploaded_by === auth()->id() || auth()->user()->can('arsip.hapus')))
                                    <button type="button" class="btn-icon hover:text-rose-600" wire:click="delete({{ $a->id }})" wire:confirm="Hapus arsip ini secara permanen?" title="Hapus"><x-icon name="trash-2" class="size-4" /></button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <x-table.empty :table="$table" colspan="6" icon="folder-heart" title="Belum ada arsip" text="Unggah SK, akta pendirian, izin operasional, notulen, dan dokumen penting lainnya." />
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-table.footer :rows="$archives" />
    </x-card>

    <x-modal wire:model="showForm" title="Unggah dokumen ke arsip" max-width="max-w-2xl">
        <form wire:submit="save" id="archive-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Judul dokumen" wire:model="form.title" required class="sm:col-span-2" placeholder="mis. SK Izin Operasional 2024" />
            <x-select label="Kategori" wire:model="form.category" :options="\App\Models\Archive::CATEGORIES" />
            <x-input label="Tanggal dokumen" type="date" wire:model="form.document_date" />
            <x-select label="Siapa yang boleh membuka" wire:model="form.access" :options="collect(\App\Models\Archive::ACCESS)->map(fn ($a) => $a[0])" />
            <x-input label="Kata kunci" wire:model="form.tags" placeholder="pisahkan dengan koma" />
            <x-textarea label="Keterangan" wire:model="form.description" rows="2" class="sm:col-span-2" />
            <x-file-input label="Berkas" wire:model="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.zip" hint="PDF, gambar, Office, CSV atau ZIP, maks. 10 MB" class="sm:col-span-2" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="archive-form" icon="save" wire:target="save,file">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
