{{--
    Navigasi bawah khusus HP (< md): 5 tujuan utama dengan ikon + label pendek. Menu lengkap tetap di hamburger header.
    Item PPDB disorot madu. Tinggi menyesuaikan area aman (safe-area) iPhone.
--}}
@php
    $items = array_values(array_filter([
        ['label' => 'Beranda', 'route' => 'home', 'icon' => 'house', 'match' => ['home']],
        ['label' => 'Profil', 'route' => 'profile.history', 'icon' => 'school', 'match' => ['profile.*', 'teachers']],
        ['label' => 'Galeri', 'route' => 'gallery', 'icon' => 'images', 'match' => ['gallery*', 'site.activities']],
        ['label' => 'Berita', 'route' => 'news.index', 'icon' => 'newspaper', 'match' => ['news.*', 'site.announcements*']],
        ['label' => 'PPDB', 'route' => 'ppdb.info', 'icon' => 'user-plus', 'match' => ['ppdb.info', 'ppdb.register', 'ppdb.status'], 'highlight' => true],
    ], fn (array $item) => Route::has($item['route'])));
@endphp
<nav class="fixed inset-x-0 bottom-0 z-40 border-t border-kakao-garis bg-kakao/97 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden" aria-label="Navigasi cepat">
    <ul class="mx-auto grid max-w-md grid-cols-5">
        @foreach ($items as $item)
            @php $active = request()->routeIs(...$item['match']); @endphp
            <li>
                <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                   @class([
                       'flex min-h-[3.75rem] flex-col items-center justify-center gap-1 px-1 text-[11px] leading-none font-bold transition',
                       'text-madu' => $active && empty($item['highlight']),
                       'text-latte hover:text-krim' => ! $active && empty($item['highlight']),
                       'text-kakao' => ! empty($item['highlight']),
                   ])>
                    @if (! empty($item['highlight']))
                        <span @class(['flex h-7 w-12 items-center justify-center rounded-full bg-madu', 'ring-2 ring-krim' => $active])><x-icon :name="$item['icon']" class="size-[18px]" /></span>
                        <span class="text-madu">{{ $item['label'] }}</span>
                    @else
                        <span @class(['flex h-7 w-12 items-center justify-center rounded-full', 'bg-kakao-garis' => $active])><x-icon :name="$item['icon']" class="size-5" /></span>
                        <span>{{ $item['label'] }}</span>
                    @endif
                </a>
            </li>
        @endforeach
    </ul>
</nav>
