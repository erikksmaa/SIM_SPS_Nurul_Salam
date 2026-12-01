{{-- Navbar publik: menu dengan dropdown (desktop) dan drawer berakordeon (HP/tablet). Data menu dari App\Support\SiteMenu. --}}
@php
    $menu = \App\Support\SiteMenu::main();
    $loginUrl = auth()->check() ? route('dashboard') : route('login');
    $loginLabel = auth()->check() ? 'Dashboard' : 'Masuk';
@endphp
<header x-data="{ drawer: false }" x-on:keydown.escape.window="drawer = false"
        class="sticky top-0 z-40 border-b border-dashed border-brand-200/80 bg-white/90 backdrop-blur">
    <div class="mx-auto flex h-18 max-w-7xl items-center gap-4 px-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-3">
            <x-logo class="size-12" />
            <span class="leading-tight">
                <span class="flex items-center gap-2">
                    <span class="font-display text-lg font-bold tracking-wide text-brand-800 uppercase">{{ setting('school_name', 'SPS Nurul Salam') }}</span>
                    <span class="hidden items-center gap-1 sm:flex" aria-hidden="true">
                        <span class="size-2 rotate-12 rounded-[2px] bg-mentari"></span>
                        <span class="size-2 rounded-full bg-jambu"></span>
                        <span class="size-2 rounded-full bg-brand-300"></span>
                    </span>
                </span>
                <span class="block text-xs text-slate-500">PAUD · Sidodadi, Kedungwuni</span>
            </span>
        </a>

        <nav class="ml-auto hidden items-center gap-0.5 xl:flex" aria-label="Menu utama">
            @foreach ($menu as $item)
                @if ($item['children'])
                    <x-site.dropdown :item="$item" />
                @else
                    <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif @class([
                        'rounded-full px-3.5 py-2 text-sm transition',
                        'bg-mentari-soft font-bold text-brand-900' => $item['active'],
                        'font-semibold text-slate-600 hover:text-brand-800' => ! $item['active'],
                    ])>{{ $item['label'] }}</a>
                @endif
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-2 xl:ml-3">
            @if (Route::has('site.search'))
                <button type="button" x-on:click="$dispatch('site-search')" class="btn-icon size-10 rounded-full" aria-label="Cari di website (Ctrl K)">
                    <x-icon name="search" />
                </button>
            @endif
            <a href="{{ route('ppdb.info') }}" class="btn-ppdb hidden sm:inline-flex">Daftar PPDB</a>
            <a href="{{ $loginUrl }}" class="btn-outline-pill hidden sm:inline-flex">
                <x-icon :name="auth()->check() ? 'layout-dashboard' : 'lock'" class="size-4" /> {{ $loginLabel }}
            </a>
            <button type="button" class="btn-icon size-10 rounded-full xl:hidden" x-on:click="drawer = true" aria-label="Buka menu" aria-controls="site-drawer" :aria-expanded="drawer.toString()">
                <x-icon name="menu" />
            </button>
        </div>
    </div>

    {{-- Drawer HP/tablet — di-teleport ke <body> karena backdrop-blur header membatasi elemen fixed --}}
    <template x-teleport="body">
    <div x-show="drawer" x-cloak x-on:keydown.escape.window="drawer = false" class="fixed inset-0 z-50 xl:hidden" x-effect="document.body.classList.toggle('overflow-hidden', drawer)">
        <div x-show="drawer" x-transition.opacity class="absolute inset-0 bg-tinta/40" x-on:click="drawer = false"></div>
        <div id="site-drawer" x-show="drawer" x-trap.noscroll="drawer" role="dialog" aria-modal="true" aria-label="Menu"
             x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
             x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
             class="absolute inset-y-0 right-0 flex w-[22rem] max-w-[88vw] flex-col bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-dashed border-brand-200/80 px-5 py-4">
                <span class="flex items-center gap-2.5">
                    <x-logo class="size-9" />
                    <span class="font-display font-bold text-brand-800 uppercase">{{ setting('school_name', 'SPS Nurul Salam') }}</span>
                </span>
                <button type="button" class="btn-icon size-10 rounded-full" x-on:click="drawer = false" aria-label="Tutup menu"><x-icon name="x" /></button>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="Menu utama">
                <ul class="space-y-1">
                    @foreach ($menu as $item)
                        <li @if ($item['children']) x-data="{ expanded: {{ $item['active'] ? 'true' : 'false' }} }" @endif>
                            @if ($item['children'])
                                <button type="button" x-on:click="expanded = ! expanded" :aria-expanded="expanded.toString()"
                                        @class(['flex w-full items-center justify-between rounded-2xl px-4 py-3 text-left font-semibold', 'bg-mentari-soft text-brand-900' => $item['active'], 'text-tinta hover:bg-krem' => ! $item['active']])>
                                    {{ $item['label'] }}
                                    <x-icon name="chevron-down" class="size-4 transition-transform" ::class="expanded && 'rotate-180'" />
                                </button>
                                <ul x-show="expanded" x-collapse class="mt-1 space-y-0.5 pl-2">
                                    @foreach ($item['children'] as $child)
                                        <li>
                                            <a href="{{ $child['url'] }}" @if ($child['active']) aria-current="page" @endif
                                               @class(['flex items-center gap-3 rounded-2xl p-2 text-sm font-semibold', 'bg-krem text-brand-800' => $child['active'], 'text-slate-700 hover:bg-krem' => ! $child['active']])>
                                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-krem text-brand-700 ring-1 ring-krem-tua"><x-icon :name="$child['icon']" class="size-5" /></span>
                                                {{ $child['label'] }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                                   @class(['block rounded-2xl px-4 py-3 font-semibold', 'bg-mentari-soft text-brand-900' => $item['active'], 'text-tinta hover:bg-krem' => ! $item['active']])>{{ $item['label'] }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="grid grid-cols-2 gap-2 border-t border-dashed border-brand-200/80 p-4">
                <a href="{{ route('ppdb.info') }}" class="btn-ppdb">Daftar PPDB</a>
                <a href="{{ $loginUrl }}" class="btn-outline-pill"><x-icon :name="auth()->check() ? 'layout-dashboard' : 'lock'" class="size-4" /> {{ $loginLabel }}</a>
            </div>
        </div>
    </div>
    </template>
</header>
