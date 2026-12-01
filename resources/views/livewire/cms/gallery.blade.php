<div>
    <x-page-header title="Galeri" subtitle="Pastikan hanya mengunggah foto anak yang walinya mengizinkan publikasi." />

    <div class="mb-6 grid gap-6 lg:grid-cols-2">
        <x-card title="Unggah foto">
            <form wire:submit="uploadPhotos" class="space-y-4">
                <x-input label="Album" wire:model="album" list="albums" />
                <datalist id="albums">@foreach ($albums as $a)<option value="{{ $a }}">@endforeach</datalist>
                <x-file-input label="Foto (bisa banyak sekaligus)" wire:model="photos" multiple accept="image/*" hint="JPG/PNG, maks. 4 MB per foto, 20 foto sekali unggah" />
                @if ($photos)<p class="text-sm text-brand-700">{{ count($photos) }} foto siap diunggah</p>@endif
                @error('photos.*')<p class="form-error">{{ $message }}</p>@enderror
                <x-button type="submit" icon="upload" wire:target="uploadPhotos,photos">Unggah</x-button>
            </form>
        </x-card>
        <x-card title="Tambah video YouTube">
            <form wire:submit="addVideo" class="space-y-4">
                <x-input label="Judul video" wire:model="videoTitle" />
                <x-input label="Tautan YouTube" wire:model="videoUrl" placeholder="https://youtu.be/..." />
                <x-button type="submit" icon="video" wire:target="addVideo">Tambahkan</x-button>
            </form>
        </x-card>
    </div>

    <x-card :padding="false">
        <x-table.toolbar :table="$table" sort-menu :bordered="false" />
    </x-card>

    @forelse ($items as $albumName => $list)
        <h2 class="mt-8 mb-3 font-display text-lg font-semibold">{{ $albumName }} <span class="text-sm font-normal text-slate-500">· {{ $list->count() }} item di halaman ini</span></h2>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
            @foreach ($list as $item)
                <div wire:key="g-{{ $item->id }}" @class(['group relative aspect-square overflow-hidden rounded-2xl bg-slate-100', 'opacity-40' => ! $item->is_published])>
                    @if ($item->url)
                        <img src="{{ $item->thumb_url }}" alt="{{ $item->title }}" class="size-full object-cover" loading="lazy">
                    @elseif ($item->youtube_id)
                        <img src="https://img.youtube.com/vi/{{ $item->youtube_id }}/hqdefault.jpg" alt="{{ $item->title }}" class="size-full object-cover">
                        <span class="absolute inset-0 flex items-center justify-center"><x-icon name="circle-play" class="size-10 text-white drop-shadow" /></span>
                    @endif
                    <div class="absolute inset-x-0 bottom-0 flex justify-end gap-1 bg-gradient-to-t from-tinta/70 p-2 opacity-0 transition group-hover:opacity-100">
                        <button type="button" wire:click="toggle({{ $item->id }})" class="rounded-lg bg-white/90 p-1.5" title="{{ $item->is_published ? 'Sembunyikan' : 'Tampilkan' }}"><x-icon :name="$item->is_published ? 'eye-off' : 'eye'" class="size-4" /></button>
                        <button type="button" wire:click="delete({{ $item->id }})" wire:confirm="Hapus item ini?" class="rounded-lg bg-white/90 p-1.5 text-rose-600" title="Hapus"><x-icon name="trash-2" class="size-4" /></button>
                    </div>
                </div>
            @endforeach
        </div>
    @empty
        <x-card class="mt-6"><x-table.empty :table="$table" :row="false" icon="images" title="Galeri masih kosong" /></x-card>
    @endforelse
    @if ($page->total())<x-card :padding="false" class="mt-6"><x-table.footer :rows="$page" :bordered="false" /></x-card>@endif
</div>
