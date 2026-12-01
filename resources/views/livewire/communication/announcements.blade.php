<div>
    <x-page-header title="Pengumuman" subtitle="Informasi resmi dari sekolah.">
        @if ($canManage)<x-button icon="plus" wire:click="create">Buat pengumuman</x-button>@endif
    </x-page-header>

    <div class="mx-auto max-w-3xl space-y-3">
        <x-card :padding="false">
            <x-table.toolbar :table="$table" sort-menu :bordered="false" />
        </x-card>
        @forelse ($announcements as $a)
            @php $read = $a->isReadBy(auth()->user()); @endphp
            <article wire:key="ann-{{ $a->id }}" @class(['card overflow-hidden transition', 'ring-2 ring-rose-200' => $a->is_urgent])>
                <button type="button" wire:click="open({{ $a->id }})" class="flex w-full items-start gap-4 p-5 text-left">
                    <span @class(['mt-1 flex size-10 shrink-0 items-center justify-center rounded-xl', 'bg-rose-50 text-rose-600' => $a->is_urgent, 'bg-brand-50 text-brand-600' => ! $a->is_urgent])>
                        <x-icon :name="$a->is_urgent ? 'siren' : 'megaphone'" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="flex flex-wrap items-center gap-2">
                            <span @class(['font-display text-lg', 'font-semibold' => ! $read, 'font-medium' => $read])>{{ $a->title }}</span>
                            @unless ($read)<span class="size-2 rounded-full bg-jambu"></span>@endunless
                        </span>
                        <span class="block text-xs text-slate-500">{{ $a->creator?->name }} · {{ $a->published_at->diffForHumans() }} · {{ $a->audience === 'kelompok' ? $a->classGroup?->name : \App\Models\Announcement::AUDIENCES[$a->audience] }}</span>
                        @if ($openId !== $a->id)<span class="mt-1 line-clamp-1 block text-sm text-slate-600">{{ $a->body }}</span>@endif
                    </span>
                </button>
                @if ($openId === $a->id)
                    <div class="border-t border-slate-100 px-5 py-4 pl-[4.75rem]">
                        <p class="leading-relaxed whitespace-pre-line text-slate-700">{{ $a->body }}</p>
                        @if ($canManage)
                            <div class="mt-4 flex items-center justify-between text-xs text-slate-500">
                                <span><x-icon name="eye" class="inline size-3.5" /> Dibaca {{ $a->reads_count }} orang</span>
                                @if ($a->created_by === auth()->id() || auth()->user()->can('pengumuman.hapus'))
                                    <button type="button" wire:click="delete({{ $a->id }})" wire:confirm="Hapus pengumuman ini?" class="font-semibold text-rose-600">Hapus</button>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif
            </article>
        @empty
            <x-card><x-table.empty :table="$table" :row="false" icon="megaphone" title="Belum ada pengumuman" /></x-card>
        @endforelse
        @if ($announcements->total())<x-card :padding="false"><x-table.footer :rows="$announcements" :bordered="false" /></x-card>@endif
    </div>

    <x-modal wire:model="showForm" title="Pengumuman baru" max-width="max-w-2xl">
        <form wire:submit="save" id="ann-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Judul" wire:model="form.title" class="sm:col-span-2" />
            <x-textarea label="Isi pengumuman" wire:model="form.body" rows="6" class="sm:col-span-2" />
            <x-select label="Ditujukan kepada" wire:model.live="form.audience" :options="$audiences" />
            @if (($form['audience'] ?? '') === 'kelompok')
                <x-select label="Kelompok" wire:model="form.class_group_id" :options="$groups" />
            @endif
            <x-input label="Waktu terbit" type="datetime-local" wire:model="form.published_at" hint="Atur waktu mendatang untuk jadwal publikasi" />
            <x-checkbox wire:model="form.is_urgent" label="Pengumuman darurat" description="Ditandai merah dan dikirim juga lewat email" />
            @unless (auth()->user()->isLimitedToTaughtGroups())
                <x-checkbox wire:model="form.is_public" label="Tampilkan juga di website sekolah" />
            @endunless
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="ann-form" icon="send" wire:target="save">Terbitkan</x-button></x-slot:footer>
    </x-modal>
</div>
