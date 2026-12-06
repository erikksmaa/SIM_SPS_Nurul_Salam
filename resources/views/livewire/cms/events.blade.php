<div>
    <x-page-header title="Agenda & kalender" subtitle="Agenda publik tampil di website dan portal orang tua.">
        <div class="flex items-center gap-1">
            <button type="button" class="btn-icon" wire:click="shift(-1)" aria-label="Bulan sebelumnya"><x-icon name="chevron-left" /></button>
            <span class="w-36 text-center font-display font-semibold">{{ tanggal($start, 'F Y') }}</span>
            <button type="button" class="btn-icon" wire:click="shift(1)" aria-label="Bulan berikutnya"><x-icon name="chevron-right" /></button>
        </div>
        @if ($canManage)
            <x-button variant="secondary" icon="tags" wire:click="manageCategories">Kategori</x-button>
            <x-button icon="plus" wire:click="create">Tambah agenda</x-button>
        @endif
    </x-page-header>

    <div class="card overflow-hidden">
        <div class="grid grid-cols-7 border-b border-slate-100 bg-slate-50 text-center text-xs font-semibold text-slate-500">
            @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $d)<div class="py-2.5"><span class="hidden sm:inline">{{ $d }}</span><span class="sm:hidden">{{ mb_substr($d, 0, 3) }}</span></div>@endforeach
        </div>
        <div class="grid grid-cols-7">
            @for ($day = $gridStart->copy(); $day->lte($gridEnd); $day->addDay())
                @php $key = $day->toDateString(); $list = $events[$key] ?? collect(); @endphp
                <div @class(['min-h-24 border-r border-b border-slate-100 p-1.5 sm:min-h-28', 'bg-slate-50/60 text-slate-400' => $day->month !== $start->month, 'bg-rose-50/40' => $day->isSunday() && $day->month === $start->month])
                     @if ($canManage) wire:dblclick="create('{{ $key }}')" @endif>
                    <span @class(['inline-flex size-6 items-center justify-center rounded-full text-xs font-semibold', 'bg-brand-700 text-white' => $day->isToday()])>{{ $day->day }}</span>
                    <div class="mt-1 space-y-1">
                        @foreach ($list as $e)
                            <button type="button" @if ($canManage) wire:click="edit({{ $e->id }})" @endif class="block w-full truncate rounded-md px-1.5 py-0.5 text-left text-[11px] font-semibold text-tinta" style="background-color: {{ $e->category?->color ?? '#94a3b8' }}26; box-shadow: inset 3px 0 0 {{ $e->category?->color ?? '#94a3b8' }}" title="{{ $e->title }}">
                                {{ $e->is_holiday ? '' : $e->start_at->format('H.i').' ' }}{{ $e->title }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endfor
        </div>
    </div>
    <div class="mt-3 flex flex-wrap gap-3 text-xs">
        @foreach ($legend as $category)<span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full" style="background-color: {{ $category->color }}"></span>{{ $category->name }}</span>@endforeach
        @if ($canManage)<span class="text-slate-400">· Klik dua kali pada tanggal untuk menambah agenda</span>@endif
    </div>

    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah agenda' : 'Agenda baru'">
        <form wire:submit="save" id="event-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Judul" wire:model="form.title" class="sm:col-span-2" />
            <x-select label="Kategori di website" wire:model="form.event_category_id" :options="$categoryOptions" placeholder="Tanpa kategori" />
            <x-select label="Jenis (internal)" wire:model="form.type" :options="collect(\App\Models\Event::TYPES)->map(fn ($t) => $t[0])->all()" />
            <x-input label="Lokasi" wire:model="form.location" class="sm:col-span-2" />
            <x-input label="Mulai" type="datetime-local" wire:model="form.start_at" />
            <x-input label="Selesai" type="datetime-local" wire:model="form.end_at" />
            <x-textarea label="Keterangan" wire:model="form.description" rows="2" class="sm:col-span-2" />
            <x-checkbox wire:model="form.is_public" label="Tampilkan di website & portal wali" />
            <x-checkbox wire:model="form.is_holiday" label="Hari libur" />
        </form>
        <x-slot:footer>
            @if ($editingId)<x-button variant="ghost" class="mr-auto text-rose-600" wire:click="delete({{ $editingId }})" wire:confirm="Hapus agenda ini?">Hapus</x-button>@endif
            <x-button variant="secondary" x-on:click="open = false">Batal</x-button>
            <x-button type="submit" form="event-form" wire:target="save">Simpan</x-button>
        </x-slot:footer>
    </x-modal>

    <x-modal wire:model="showCategories" title="Kategori agenda (warna di kalender website)">
        <form wire:submit="saveCategories" id="category-form" class="space-y-2">
            @foreach ($categories as $index => $category)
                <div class="flex items-center gap-2" wire:key="cat-{{ $index }}">
                    <input type="color" wire:model="categories.{{ $index }}.color" class="h-10 w-12 shrink-0 cursor-pointer rounded-lg border border-slate-200" aria-label="Warna kategori {{ $index + 1 }}">
                    <input type="text" wire:model="categories.{{ $index }}.name" class="form-control" placeholder="Nama kategori" aria-label="Nama kategori {{ $index + 1 }}">
                    <button type="button" class="btn-icon hover:text-rose-600" wire:click="removeCategory({{ $index }})" wire:confirm="Hapus kategori ini? Agenda di kategori ini menjadi tanpa kategori." aria-label="Hapus kategori"><x-icon name="trash-2" class="size-4" /></button>
                </div>
            @endforeach
            @error('categories.*.name')<p class="form-error">{{ $message }}</p>@enderror
            @error('categories.*.color')<p class="form-error">{{ $message }}</p>@enderror
            <button type="button" wire:click="addCategory" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:underline"><x-icon name="plus" class="size-4" /> Tambah kategori</button>
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="category-form" wire:target="saveCategories">Simpan kategori</x-button></x-slot:footer>
    </x-modal>
</div>
