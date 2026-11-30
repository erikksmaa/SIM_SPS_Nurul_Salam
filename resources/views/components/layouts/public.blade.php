@props(['title' => null, 'description' => null])
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ filled($title) ? $title.' — ' : '' }}{{ setting('school_full_name', 'SPS Nurul Salam') }}</title>
    <meta name="description" content="{{ $description ?? setting('hero_subtitle') }}">
    <meta property="og:title" content="{{ $title ?? setting('school_full_name') }}">
    <meta property="og:description" content="{{ $description ?? setting('hero_subtitle') }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-screen flex-col">
    @php
        $nav = [
            ['Beranda', 'home'], ['Profil', 'about'], ['Program', 'programs'], ['Berita', 'news.index'],
            ['Galeri', 'gallery'], ['Agenda', 'agenda'], ['Kontak', 'contact'],
        ];
        $openPeriod = \App\Models\PpdbPeriod::open();
    @endphp

    @if ($openPeriod)
        <a href="{{ route('ppdb.info') }}" class="block bg-mentari px-4 py-2 text-center text-sm font-semibold text-tinta hover:brightness-95">
            {{ $openPeriod->name }} sudah dibuka sampai {{ tanggal($openPeriod->end_date) }}. Daftarkan Ananda secara online.
        </a>
    @endif

    <header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-slate-100 bg-white/90 backdrop-blur">
        <div class="mx-auto flex h-18 max-w-7xl items-center gap-6 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <x-logo class="size-11 rounded-2xl ring-1 ring-brand-100" />
                <span class="leading-tight">
                    <span class="block font-display text-lg font-semibold text-brand-800">{{ setting('school_name', 'SPS Nurul Salam') }}</span>
                    <span class="block text-xs text-slate-500">PAUD · Sidodadi, Kedungwuni</span>
                </span>
            </a>

            <nav class="ml-auto hidden items-center gap-1 lg:flex">
                @foreach ($nav as [$label, $route])
                    <a href="{{ route($route) }}" @class([
                        'rounded-full px-3.5 py-2 text-sm font-semibold transition',
                        'bg-brand-50 text-brand-800' => request()->routeIs($route.'*'),
                        'text-slate-600 hover:text-brand-800' => ! request()->routeIs($route.'*'),
                    ])>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="ml-auto flex items-center gap-2 lg:ml-2">
                <a href="{{ route('ppdb.info') }}" class="btn btn-primary hidden rounded-full sm:inline-flex">Daftar PPDB</a>
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-secondary hidden rounded-full sm:inline-flex">
                    {{ auth()->check() ? 'Dashboard' : 'Masuk' }}
                </a>
                <button type="button" class="btn-icon lg:hidden" x-on:click="open = !open" aria-label="Menu">
                    <x-icon name="menu" x-show="!open" /><x-icon name="x" x-show="open" x-cloak />
                </button>
            </div>
        </div>
        <nav x-show="open" x-cloak x-transition class="border-t border-slate-100 bg-white px-4 py-3 lg:hidden">
            @foreach ($nav as [$label, $route])
                <a href="{{ route($route) }}" class="block rounded-xl px-3 py-2.5 font-semibold text-slate-700 hover:bg-brand-50">{{ $label }}</a>
            @endforeach
            <div class="mt-3 grid grid-cols-2 gap-2">
                <a href="{{ route('ppdb.info') }}" class="btn btn-primary">Daftar PPDB</a>
                <a href="{{ route('login') }}" class="btn btn-secondary">Masuk</a>
            </div>
        </nav>
    </header>

    <main class="flex-1">
        {{ $slot }}
    </main>

    <footer class="relative overflow-hidden bg-brand-800 text-brand-100">
        <div class="pointer-events-none absolute inset-0 bg-kawung-light opacity-30"></div>
        <div class="relative mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-2 lg:grid-cols-4 lg:px-8">
            <div class="lg:col-span-2">
                <div class="flex items-center gap-3">
                    <x-logo class="size-12" />
                    <div>
                        <p class="font-display text-xl font-semibold text-white">{{ setting('school_full_name') }}</p>
                        <p class="text-sm text-brand-200">NPSN {{ setting('npsn') }} · {{ setting('status') }}</p>
                    </div>
                </div>
                <p class="mt-5 max-w-md text-sm leading-relaxed text-brand-100/80">{{ setting('vision') }}</p>
                <div class="mt-5 flex gap-2">
                    @foreach (['instagram' => 'instagram', 'facebook' => 'facebook', 'youtube' => 'youtube'] as $key => $icon)
                        @if (setting($key))
                            <a href="{{ setting($key) }}" target="_blank" rel="noopener" class="flex size-10 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20" aria-label="{{ ucfirst($key) }}">
                                <x-icon :name="$icon" class="size-4" />
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
            <div>
                <p class="font-display font-semibold text-white">Kontak</p>
                <ul class="mt-4 space-y-3 text-sm">
                    <li class="flex gap-2.5"><x-icon name="map-pin" class="mt-0.5 size-4 text-mentari" /> {{ setting('address') }}</li>
                    <li class="flex gap-2.5"><x-icon name="phone" class="mt-0.5 size-4 text-mentari" /> {{ setting('phone') }}</li>
                    <li class="flex gap-2.5"><x-icon name="mail" class="mt-0.5 size-4 text-mentari" /> {{ setting('email') }}</li>
                    <li class="flex gap-2.5"><x-icon name="clock" class="mt-0.5 size-4 text-mentari" /> {{ setting('opening_hours') }}</li>
                </ul>
            </div>
            <div>
                <p class="font-display font-semibold text-white">Tautan</p>
                <ul class="mt-4 space-y-2 text-sm">
                    <li><a href="{{ route('ppdb.info') }}" class="hover:text-white">Informasi PPDB</a></li>
                    <li><a href="{{ route('ppdb.status') }}" class="hover:text-white">Cek status pendaftaran</a></li>
                    <li><a href="{{ route('faq') }}" class="hover:text-white">Pertanyaan umum</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-white">Portal orang tua & guru</a></li>
                </ul>
            </div>
        </div>
        <div class="relative border-t border-white/10 py-5 text-center text-xs text-brand-200/80">
            &copy; {{ date('Y') }} {{ setting('school_full_name') }}. Hak cipta dilindungi.
        </div>
    </footer>

    @if (setting('whatsapp'))
        <a href="https://wa.me/{{ setting('whatsapp') }}" target="_blank" rel="noopener"
           class="fixed right-5 bottom-5 z-40 flex size-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-lg shadow-emerald-900/20 transition hover:scale-105"
           aria-label="Hubungi via WhatsApp">
            <x-icon name="message-circle" class="size-7" />
        </a>
    @endif

    <x-toaster />
    @livewireScripts
</body>
</html>
