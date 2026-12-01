@props(['title' => null, 'description' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ filled($title) ? $title.' — ' : '' }}{{ setting('school_name', config('app.name')) }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-[#f8f3ee]">
    @php
        $user = auth()->user();
        $menu = \App\Support\Menu::for($user);
        $canSearchStudents = $user->can('peserta_didik.lihat');
    @endphp

    <div x-data="{ sidebar: false }" class="min-h-screen lg:pl-72">
        {{-- Sidebar --}}
        <div x-show="sidebar" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-tinta/40 lg:hidden" x-on:click="sidebar = false"></div>
        <aside :class="sidebar ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col overflow-hidden bg-gradient-to-b from-brand-600 via-brand-700 to-brand-900 transition-transform duration-200">

            {{-- Ilustrasi dedaunan botanikal, memudar ke warna sidebar --}}
            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-80 overflow-hidden" aria-hidden="true">
                <svg viewBox="0 0 288 320" preserveAspectRatio="xMidYMax slice" class="absolute inset-0 size-full">
                    <g fill="none" stroke-linecap="round">
                        <path d="M-10 330 C 40 260, 70 210, 60 120" stroke="#2e190b" stroke-width="3"/>
                        <path d="M300 330 C 250 270, 230 220, 240 150" stroke="#2e190b" stroke-width="3"/>
                        <path d="M120 340 C 140 290, 150 250, 175 205" stroke="#2e190b" stroke-width="2.5"/>
                    </g>
                    {{-- Daun kiri --}}
                    <path d="M60 120 C 20 110, 5 70, 18 40 C 52 55, 70 90, 60 120Z" fill="#b88e6c"/>
                    <path d="M58 170 C 95 150, 120 160, 130 185 C 100 200, 72 195, 58 170Z" fill="#ead8c8" opacity=".85"/>
                    <path d="M45 215 C 5 210, -15 185, -12 160 C 20 165, 42 185, 45 215Z" fill="#2e190b"/>
                    <path d="M35 260 C 70 240, 98 250, 108 278 C 75 290, 48 282, 35 260Z" fill="#b88e6c" opacity=".9"/>
                    {{-- Daun kanan --}}
                    <path d="M240 150 C 275 130, 295 100, 290 70 C 258 85, 238 115, 240 150Z" fill="#ead8c8" opacity=".85"/>
                    <path d="M238 200 C 200 190, 180 200, 172 225 C 205 238, 230 228, 238 200Z" fill="#b88e6c"/>
                    <path d="M252 245 C 290 240, 305 215, 300 190 C 270 198, 250 220, 252 245Z" fill="#2e190b"/>
                    {{-- Daun tengah --}}
                    <path d="M175 205 C 150 180, 152 150, 170 128 C 190 150, 192 182, 175 205Z" fill="#b88e6c" opacity=".9"/>
                    <path d="M150 262 C 120 255, 100 268, 95 292 C 125 300, 145 288, 150 262Z" fill="#ead8c8" opacity=".75"/>
                    {{-- Aksen bunga & buah --}}
                    <circle cx="18" cy="40" r="7" fill="#e2577f"/>
                    <circle cx="290" cy="70" r="6" fill="#f5b52e"/>
                    <circle cx="170" cy="126" r="5" fill="#f5b52e"/>
                    <circle cx="96" cy="230" r="4" fill="#e2577f" opacity=".9"/>
                    <circle cx="205" cy="270" r="5" fill="#f5b52e" opacity=".9"/>
                </svg>
                <div class="absolute inset-0 bg-gradient-to-b from-brand-700 via-brand-800/60 to-transparent"></div>
            </div>

            {{-- Emblem sekolah --}}
            <a href="{{ $user->isParent() ? route('parent.home') : route('dashboard') }}" wire:navigate class="relative flex flex-col items-center px-6 pt-7 pb-5 text-center">
                <span class="flex size-14 items-center justify-center rounded-2xl bg-white p-1.5 shadow-md ring-4 ring-brand-200/30">
                    <x-logo class="size-full" />
                </span>
                <span class="mt-3 block font-display text-lg font-semibold leading-tight text-white">{{ setting('school_name', 'SPS Nurul Salam') }}</span>
                <span class="block text-xs text-brand-200">{{ $user->isParent() ? 'Portal Orang Tua' : 'Sistem Informasi Sekolah' }}</span>
            </a>

            <nav class="relative flex-1 overflow-y-auto px-4 pb-6 [scrollbar-width:none]">
                @foreach ($menu as $section => $items)
                    @if ($section)<p class="nav-section">{{ $section }}</p>@else<div class="mt-2"></div>@endif
                    <ul class="space-y-0.5">
                        @foreach ($items as [$label, $route, $icon, $roles, $pattern])
                            <li>
                                <a href="{{ route($route) }}" wire:navigate @class(['nav-link', 'active' => request()->routeIs($pattern)])>
                                    <x-icon :name="$icon" class="size-[1.15rem]" />
                                    <span class="truncate">{{ $label }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </nav>

            <div class="relative border-t border-white/10 p-4">
                <a href="{{ route('home') }}" class="nav-link" target="_blank"><x-icon name="globe" class="size-[1.15rem]" /> Lihat website sekolah</a>
            </div>
        </aside>

        {{-- Topbar melayang --}}
        <header class="sticky top-4 z-30 mx-4 mt-4 rounded-2xl bg-white px-4 py-3 shadow-[0_10px_28px_rgba(42,30,24,0.06)] sm:mx-6 sm:px-6 lg:mx-8">
            <div class="flex items-center gap-3">
                <button type="button" class="btn-icon lg:hidden" x-on:click="sidebar = true" aria-label="Buka menu"><x-icon name="menu" /></button>

                <div class="flex min-w-0 flex-1 items-center gap-4">
                    <p class="hidden truncate font-display text-lg font-semibold text-tinta xl:block">Selamat Datang di {{ setting('school_name', 'SPS Nurul Salam') }}</p>
                    @if ($user->isParent())
                        <livewire:portal.child-switcher />
                    @elseif ($year = \App\Models\AcademicYear::current())
                        <span class="hidden shrink-0 items-center gap-2 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700 ring-1 ring-brand-100 sm:inline-flex">
                            <x-icon name="calendar" class="size-3.5" /> {{ $year->label }}
                        </span>
                    @endif
                </div>

                @if ($canSearchStudents)
                    <form method="GET" action="{{ route('students.index') }}" role="search" class="hidden items-center rounded-full bg-slate-100 py-1 pr-1 pl-4 md:flex">
                        <label for="topbar-search" class="sr-only">Cari peserta didik</label>
                        <input id="topbar-search" type="search" name="cari" placeholder="Cari peserta didik..." class="w-40 border-0 bg-transparent p-0 text-sm text-tinta placeholder:text-slate-400 focus:ring-0 focus:outline-none lg:w-52">
                        <button type="submit" class="flex size-8 items-center justify-center rounded-full bg-brand-700 text-white transition hover:bg-brand-800" aria-label="Cari">
                            <x-icon name="search" class="size-4" />
                        </button>
                    </form>
                @endif

                <livewire:notification-bell />

                <div x-data="{ open: false }" class="relative">
                    <button type="button" x-on:click="open = !open" class="flex items-center gap-3 rounded-xl p-1.5 pr-2 transition hover:bg-slate-100">
                        <x-avatar :name="$user->name" :src="$user->avatar_thumb_url" />
                        <span class="hidden text-left leading-tight sm:block">
                            <span class="block max-w-40 truncate text-sm font-semibold">{{ $user->name }}</span>
                            <span class="block text-xs text-slate-500">{{ $user->role_label }}</span>
                        </span>
                        <x-icon name="chevron-down" class="hidden size-4 text-slate-400 sm:block" />
                    </button>
                    <div x-show="open" x-cloak x-transition.origin.top.right x-on:click.outside="open = false"
                         class="absolute right-0 mt-2 w-56 rounded-2xl border border-slate-100 bg-white p-2 shadow-xl shadow-tinta/5">
                        <a href="{{ route('profile') }}" wire:navigate class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm hover:bg-slate-50"><x-icon name="user-round" class="size-4" /> Profil & kata sandi</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-sm text-rose-600 hover:bg-rose-50"><x-icon name="log-out" class="size-4" /> Keluar</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            {{ $slot }}
        </main>
    </div>

    <x-toaster />
    @livewireScripts
</body>
</html>
