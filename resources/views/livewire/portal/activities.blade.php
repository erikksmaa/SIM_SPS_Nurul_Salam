<div>
    <x-page-header title="Kegiatan & buku penghubung" :subtitle="($child->nickname ?: $child->name).' · '.$child->classGroup?->name" />

    <nav class="mb-6 flex gap-6 border-b border-slate-200">
        <button type="button" wire:click="$set('tab', 'catatan')" @class(['tab', 'active' => $tab === 'catatan'])>Buku penghubung</button>
        <button type="button" wire:click="$set('tab', 'kegiatan')" @class(['tab', 'active' => $tab === 'kegiatan'])>Kegiatan kelas</button>
    </nav>

    @if ($tab === 'catatan')
        <div class="mx-auto max-w-3xl space-y-4">
            @forelse ($notes as $n)
                <x-card wire:key="note-{{ $n->id }}" :title="tanggal($n->date, 'l, d F Y')" :subtitle="$n->teacher?->name">
                    <div class="flex flex-wrap gap-2 text-sm">
                        @if ($n->mood)<x-badge color="amber"><x-icon :name="\App\Models\DailyNote::MOOD_ICONS[$n->mood] ?? 'smile'" class="size-3.5" /> {{ \App\Models\DailyNote::MOODS[$n->mood] ?? $n->mood }}</x-badge>@endif
                        @if ($n->meal)<x-badge color="brand">Makan: {{ \App\Models\DailyNote::MEALS[$n->meal] }}</x-badge>@endif
                        @if ($n->drink)<x-badge color="sky">Minum: {{ $n->drink }}</x-badge>@endif
                        @if ($n->rest)<x-badge color="pink">{{ \App\Models\DailyNote::RESTS[$n->rest] }}</x-badge>@endif
                        @if ($n->health)<x-badge color="rose">{{ $n->health }}</x-badge>@endif
                    </div>
                    @if ($n->teacher_note)<p class="mt-3 leading-relaxed">{{ $n->teacher_note }}</p>@endif
                    @if ($n->supplies)<p class="mt-2 text-sm text-amber-800"><x-icon name="backpack" class="inline size-4" /> Bawa: {{ $n->supplies }}</p>@endif

                    @if ($n->parent_reply)
                        <p class="mt-4 rounded-2xl bg-langit-soft/60 p-3 text-sm"><span class="font-semibold">Tanggapan Anda:</span> {{ $n->parent_reply }}</p>
                    @else
                        <form wire:submit="reply({{ $n->id }})" class="mt-4 flex gap-2">
                            <input type="text" wire:model="replies.{{ $n->id }}" placeholder="Tulis tanggapan untuk guru…" class="form-control">
                            <x-button type="submit" icon="send" wire:target="reply">Kirim</x-button>
                        </form>
                        @error('replies.'.$n->id)<p class="form-error">{{ $message }}</p>@enderror
                    @endif
                </x-card>
            @empty
                <x-card><x-empty icon="notebook-pen" title="Belum ada catatan" /></x-card>
            @endforelse
            <div>{{ $notes->links() }}</div>
        </div>
    @else
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($activities as $a)
                <article class="card overflow-hidden">
                    @if ($a->photo_url)<img src="{{ $a->photo_url }}" alt="" class="aspect-[16/10] w-full object-cover">@endif
                    <div class="p-5">
                        <div class="flex items-center justify-between"><x-badge :color="$a->category_color">{{ $a->category_label }}</x-badge><span class="text-xs text-slate-500">{{ tanggal($a->date, 'd M Y') }}</span></div>
                        <h3 class="mt-3 font-display text-lg font-semibold">{{ $a->title }}</h3>
                        <p class="mt-1 text-sm text-slate-600">{{ $a->description }}</p>
                        @if ($a->home_activity)
                            <p class="mt-3 rounded-xl bg-brand-50 p-3 text-sm text-brand-900"><span class="font-semibold">Coba di rumah:</span> {{ $a->home_activity }}</p>
                        @endif
                    </div>
                </article>
            @empty
                <x-card class="md:col-span-3"><x-empty icon="palette" title="Belum ada kegiatan" /></x-card>
            @endforelse
        </div>
        <div class="mt-6">{{ $activities->links() }}</div>
    @endif
</div>
