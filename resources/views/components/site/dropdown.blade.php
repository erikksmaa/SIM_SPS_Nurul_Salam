{{--
    Dropdown navbar desktop. Buka saat hover atau klik; tutup dengan Esc, klik di luar, atau fokus keluar.
    Keyboard: Enter/Spasi membuka, panah bawah masuk ke daftar, panah atas/bawah berpindah item.
--}}
@props(['item'])
@php $panelId = 'menu-'.\Illuminate\Support\Str::slug($item['label']); @endphp
<div class="relative" x-data="{ open: false, timer: null }"
     x-on:mouseenter="clearTimeout(timer); open = true"
     x-on:mouseleave="timer = setTimeout(() => open = false, 150)"
     x-on:click.outside="open = false"
     x-on:focusout="if (! $el.contains($event.relatedTarget)) open = false"
     x-on:keydown.escape.prevent.stop="open = false; $refs.trigger.focus()">
    <button type="button" x-ref="trigger"
            x-on:click="open = ! open"
            x-on:keydown.down.prevent="open = true; $nextTick(() => $focus.within($refs.panel).first())"
            :aria-expanded="open.toString()" aria-haspopup="true" aria-controls="{{ $panelId }}"
            @class([
                'inline-flex items-center gap-1 rounded-full px-3.5 py-2 text-sm transition',
                'bg-mentari-soft font-bold text-brand-900' => $item['active'],
                'font-semibold text-slate-600 hover:text-brand-800' => ! $item['active'],
            ])>
        {{ $item['label'] }}
        <x-icon name="chevron-down" class="size-4 transition-transform" ::class="open && 'rotate-180'" />
    </button>

    <div x-ref="panel" id="{{ $panelId }}" x-show="open" x-cloak
         x-transition:enter="transition duration-150 ease-out" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition duration-100 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         x-on:keydown.down.prevent="$focus.within($refs.panel).wrap().next()"
         x-on:keydown.up.prevent="$focus.within($refs.panel).wrap().previous()"
         class="absolute top-full left-1/2 z-50 w-80 -translate-x-1/2 pt-3">
        <ul class="rounded-3xl bg-white p-2 shadow-[0_18px_40px_rgba(42,30,24,0.12)] ring-1 ring-krem-tua">
            @foreach ($item['children'] as $child)
                <li>
                    <a href="{{ $child['url'] }}" @if ($child['active']) aria-current="page" @endif
                       @class([
                           'flex items-center gap-3 rounded-2xl p-2 pr-3 text-sm font-semibold transition hover:bg-krem focus-visible:bg-krem',
                           'bg-krem text-brand-800' => $child['active'],
                           'text-tinta' => ! $child['active'],
                       ])>
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-krem text-brand-700 ring-1 ring-krem-tua">
                            <x-icon :name="$child['icon']" class="size-5" />
                        </span>
                        {{ $child['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</div>
