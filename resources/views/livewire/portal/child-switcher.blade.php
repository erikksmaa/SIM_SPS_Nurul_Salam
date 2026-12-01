<div x-data="{ open: false }" class="relative inline-block">
    @if ($active)
        <button type="button" x-on:click="open = !open" @class(['flex items-center gap-2.5 rounded-full bg-brand-50 py-1 pr-3 pl-1 text-left', 'cursor-default' => $children->count() < 2])>
            <x-avatar :name="$active->name" :src="$active->photo_thumb_url" size="size-8" />
            <span class="leading-tight">
                <span class="block text-sm font-semibold text-brand-900">{{ $active->nickname ?: $active->name }}</span>
                <span class="block text-xs text-brand-700">{{ $active->classGroup?->name }}</span>
            </span>
            @if ($children->count() > 1)<x-icon name="chevrons-up-down" class="size-4 text-brand-600" />@endif
        </button>
        @if ($children->count() > 1)
            <div x-show="open" x-cloak x-transition x-on:click.outside="open = false" class="absolute left-0 z-50 mt-2 w-64 rounded-2xl border border-slate-100 bg-white p-2 shadow-xl">
                <p class="px-3 py-1.5 text-xs text-slate-500">Pilih anak</p>
                @foreach ($children as $c)
                    <button type="button" wire:click="switchTo({{ $c->id }})" @class(['flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left hover:bg-slate-50', 'bg-brand-50' => $c->id === $active->id])>
                        <x-avatar :name="$c->name" :src="$c->photo_thumb_url" size="size-8" />
                        <span><span class="block text-sm font-semibold">{{ $c->name }}</span><span class="text-xs text-slate-500">{{ $c->classGroup?->name }}</span></span>
                    </button>
                @endforeach
            </div>
        @endif
    @endif
</div>
