<div>
    <x-page-header title="Notifikasi" subtitle="Notifikasi lama yang sudah dibaca dibersihkan otomatis setelah 90 hari.">
        <x-button variant="secondary" icon="check-check" wire:click="markAllAsRead">Tandai semua dibaca</x-button>
    </x-page-header>
    <x-card :padding="false" class="mx-auto max-w-3xl">
        <ul class="divide-y divide-slate-100">
            @forelse ($notifications as $n)
                <li @class(['flex gap-4 px-5 py-4', 'bg-brand-50/40' => ! $n->read_at])>
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white text-brand-600 ring-1 ring-slate-100"><x-icon :name="$n->data['icon'] ?? 'bell'" class="size-5" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">{{ $n->data['title'] ?? '' }}</p>
                        <p class="text-sm text-slate-600">{{ $n->data['body'] ?? '' }}</p>
                        <p class="mt-1 text-xs text-slate-400">{{ $n->created_at->translatedFormat('d M Y H.i') }}</p>
                    </div>
                    @if ($n->data['url'] ?? null)<a href="{{ $n->data['url'] }}" wire:navigate class="btn btn-secondary btn-sm self-center">Buka</a>@endif
                </li>
            @empty
                <li><x-empty icon="bell" title="Belum ada notifikasi" /></li>
            @endforelse
        </ul>
        <div class="px-5 py-4">{{ $notifications->links() }}</div>
    </x-card>
</div>
