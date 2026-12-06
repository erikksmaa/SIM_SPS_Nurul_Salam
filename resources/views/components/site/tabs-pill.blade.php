{{--
    Deret tab berbentuk pil; bisa digulir horizontal di HP dengan bayangan penanda di kanan.
    Pemakaian: <x-site.tabs-pill :items="[['label' => 'Foto', 'href' => '...', 'active' => true], ...]" fade="from-kertas" />
--}}
@props(['items', 'fade' => 'from-white', 'label' => 'Pilihan tampilan'])
<div x-data="{ more: false, check() { const s = this.$refs.scroller; this.more = s.scrollLeft + s.clientWidth < s.scrollWidth - 4 } }"
     x-init="check()" x-on:resize.window.debounce.100ms="check()" {{ $attributes->merge(['class' => 'relative']) }}>
    <nav x-ref="scroller" x-on:scroll.passive="check()" class="flex snap-x gap-2 overflow-x-auto pb-1 [scrollbar-width:none]" aria-label="{{ $label }}">
        @foreach ($items as $item)
            <a href="{{ $item['href'] }}" @if ($item['active'] ?? false) aria-current="page" @endif
               @class([
                   'shrink-0 snap-start rounded-full px-4 py-2 text-sm font-semibold whitespace-nowrap transition',
                   'bg-madu font-extrabold text-kakao' => $item['active'] ?? false,
                   'bg-krem text-slate-700 ring-1 ring-krem-tua hover:bg-white hover:text-brand-800' => ! ($item['active'] ?? false),
               ])>{{ $item['label'] }}</a>
        @endforeach
    </nav>
    <span x-show="more" x-transition.opacity class="pointer-events-none absolute inset-y-0 right-0 flex w-12 items-center justify-end bg-gradient-to-l {{ $fade }} to-transparent" aria-hidden="true">
        <x-icon name="chevron-right" class="size-4 text-slate-500" />
    </span>
</div>
