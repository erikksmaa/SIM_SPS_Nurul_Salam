<div>
    <x-page-header title="Pesan wali" subtitle="Percakapan pribadi dengan orang tua/wali anak di kelompok Anda. Bersifat rahasia — hanya guru kelompok dan wali anak yang dapat membaca." />

    <div class="grid gap-6 lg:grid-cols-[20rem_1fr]">
        <x-card :padding="false">
            <div class="border-b border-slate-100 p-3"><x-search wire:model.live.debounce.300ms="search" placeholder="Cari anak..." /></div>
            <ul class="max-h-[60vh] divide-y divide-slate-100 overflow-y-auto">
                @forelse ($students as $s)
                    <li wire:key="st-{{ $s->id }}">
                        <button type="button" wire:click="open({{ $s->id }})" @class(['flex w-full items-center gap-3 px-4 py-3 text-left transition hover:bg-brand-50/50', 'bg-brand-50' => $active?->id === $s->id])>
                            <x-avatar :name="$s->name" />
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-semibold">{{ $s->nickname ?: $s->name }}</span>
                                <span class="block truncate text-xs text-slate-500">{{ $s->classGroup?->name }}{{ $s->last_message_at ? ' · '.$s->last_message_at->diffForHumans() : '' }}</span>
                            </span>
                            @if ($s->unread)<span class="rounded-full bg-jambu px-2 py-0.5 text-xs font-bold text-white">{{ $s->unread }}</span>@endif
                        </button>
                    </li>
                @empty
                    <li class="px-4 py-8 text-center text-sm text-slate-500">Tidak ada anak di kelompok yang Anda ampu.</li>
                @endforelse
            </ul>
        </x-card>

        <x-card :title="$active ? $active->name : 'Pilih anak'" :subtitle="$active ? 'Wali: '.$active->guardians->pluck('name')->implode(', ') : 'Pilih anak di sebelah kiri untuk membuka percakapan.'" :padding="false">
            @if ($active)
                @include('livewire.partials.message-thread')
            @else
                <x-empty icon="messages-square" title="Belum ada percakapan dipilih" />
            @endif
        </x-card>
    </div>
</div>
