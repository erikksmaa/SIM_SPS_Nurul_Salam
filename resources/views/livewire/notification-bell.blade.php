<div x-data="{ open: false }" class="relative" wire:poll.30s.visible>
    <button type="button" x-on:click="open = !open" class="btn-icon relative" aria-label="Notifikasi">
        <x-icon name="bell" />
        @if ($unread)
            <span class="absolute top-1 right-1 flex min-w-4 items-center justify-center rounded-full bg-jambu px-1 text-[10px] font-bold text-white">{{ $unread > 9 ? '9+' : $unread }}</span>
        @endif
    </button>
    <div x-show="open" x-cloak x-transition.origin.top.right x-on:click.outside="open = false"
         class="absolute right-0 mt-2 w-[22rem] max-w-[calc(100vw-2rem)] rounded-2xl border border-slate-100 bg-white shadow-xl shadow-tinta/5">
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
            <p class="font-display font-semibold">Notifikasi</p>
            @if ($unread)<button type="button" wire:click="markAllAsRead" class="text-xs font-semibold text-brand-700">Tandai semua dibaca</button>@endif
        </div>
        <ul class="max-h-96 divide-y divide-slate-50 overflow-y-auto">
            @forelse ($items as $n)
                <li>
                    <button type="button" wire:click="markAsRead('{{ $n->id }}')" @class(['flex w-full gap-3 px-4 py-3 text-left hover:bg-slate-50', 'bg-brand-50/50' => ! $n->read_at])>
                        <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-white text-brand-600 ring-1 ring-slate-100"><x-icon :name="$n->data['icon'] ?? 'bell'" class="size-4" /></span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold">{{ $n->data['title'] ?? '' }}</span>
                            <span class="line-clamp-2 block text-xs text-slate-600">{{ $n->data['body'] ?? '' }}</span>
                            <span class="block text-[11px] text-slate-400">{{ $n->created_at->diffForHumans() }}</span>
                        </span>
                    </button>
                </li>
            @empty
                <li class="px-4 py-8 text-center text-sm text-slate-500">Belum ada notifikasi.</li>
            @endforelse
        </ul>
        <a href="{{ route('notifications') }}" wire:navigate class="block border-t border-slate-100 px-4 py-3 text-center text-sm font-semibold text-brand-700 hover:bg-slate-50">Lihat semua</a>
    </div>
</div>
