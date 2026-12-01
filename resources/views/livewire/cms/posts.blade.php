<div>
    <x-page-header title="Berita & artikel" subtitle="Konten yang diterbitkan tampil di halaman Berita website sekolah.">
        <x-button icon="plus" wire:click="create">Tulis berita</x-button>
    </x-page-header>
    <x-card :padding="false">
        <x-table.toolbar :table="$table" />
        <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <x-table.th-sort :table="$table" column="title">Judul</x-table.th-sort>
                    <th>Jenis</th>
                    <x-table.th-sort :table="$table" column="published_at">Tanggal terbit</x-table.th-sort>
                    <th>Status</th><th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($posts as $p)
                    <tr wire:key="post-{{ $p->id }}">
                        <td><div class="flex items-center gap-3">@if ($p->cover_url)<img src="{{ $p->cover_thumb_url }}" class="size-10 rounded-lg object-cover" alt="">@endif<span><span class="block font-semibold">{{ $p->title }}</span><span class="text-xs text-slate-500">{{ $p->author?->name }}</span></span></div></td>
                        <td>{{ ucfirst($p->type) }}</td>
                        <td>{{ tanggal($p->published_at, 'd M Y H.i') }}</td>
                        <td>@if ($p->is_published && $p->published_at <= now())<x-badge color="emerald">Tayang</x-badge>@elseif ($p->is_published)<x-badge color="sky">Terjadwal</x-badge>@else<x-badge>Draf</x-badge>@endif</td>
                        <td class="text-right whitespace-nowrap">
                            @if ($p->is_published)<a href="{{ route('news.show', $p) }}" target="_blank" class="btn-icon"><x-icon name="external-link" class="size-4" /></a>@endif
                            <button type="button" class="btn-icon" wire:click="edit({{ $p->id }})"><x-icon name="pencil" class="size-4" /></button>
                            <button type="button" class="btn-icon hover:text-rose-600" wire:click="delete({{ $p->id }})" wire:confirm="Hapus berita ini?"><x-icon name="trash-2" class="size-4" /></button>
                        </td>
                    </tr>
                @empty
                    <x-table.empty :table="$table" colspan="5" icon="newspaper" title="Belum ada berita" />
                @endforelse
            </tbody>
        </table>
        </div>
        <x-table.footer :rows="$posts" />
    </x-card>

    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah berita' : 'Tulis berita'" max-width="max-w-3xl">
        <form wire:submit="save" id="post-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Judul" wire:model="form.title" class="sm:col-span-2" />
            <x-select label="Jenis" wire:model="form.type" :options="['berita' => 'Berita', 'artikel' => 'Artikel']" />
            <x-input label="Waktu terbit" type="datetime-local" wire:model="form.published_at" />
            <x-file-input label="Gambar sampul" wire:model="cover" accept="image/*" class="sm:col-span-2" :file="$cover" hint="Rasio 16:9 disarankan, maks. 4 MB" />
            <x-textarea label="Ringkasan" wire:model="form.excerpt" rows="2" hint="Kosongkan untuk diambil otomatis dari isi" class="sm:col-span-2" />
            <x-textarea label="Isi" wire:model="form.body" rows="10" class="sm:col-span-2" hint="Pisahkan paragraf dengan baris kosong. Format: **tebal**, *miring*, ## Subjudul, - daftar" />
            <x-checkbox wire:model="form.is_published" label="Terbitkan" class="sm:col-span-2" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="post-form" wire:target="save,cover">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
