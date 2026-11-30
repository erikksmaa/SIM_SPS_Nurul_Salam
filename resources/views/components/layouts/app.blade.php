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
<body class="bg-kabut/60">
    @php $user = auth()->user(); $menu = \App\Support\Menu::for($user); @endphp

    <div x-data="{ sidebar: false }" class="min-h-screen lg:pl-72">
        {{-- Sidebar --}}
        <div x-show="sidebar" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-tinta/40 lg:hidden" x-on:click="sidebar = false"></div>
        <aside :class="sidebar ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col bg-brand-800 transition-transform duration-200">
            <div class="pointer-events-none absolute inset-0 bg-kawung-light opacity-25"></div>
            <a href="{{ $user->isParent() ? route('parent.home') : route('dashboard') }}" wire:navigate class="relative flex items-center gap-3 px-6 pt-6 pb-4">
                <x-logo class="size-11" />
                <span class="leading-tight">
                    <span class="block font-display text-lg font-semibold text-white">{{ setting('school_name', 'SPS Nurul Salam') }}</span>
                    <span class="block text-xs text-brand-200">{{ $user->isParent() ? 'Portal Orang Tua' : 'Sistem Informasi Sekolah' }}</span>
                </span>
            </a>

            <nav class="relative flex-1 overflow-y-auto px-4 pb-6">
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

        {{-- Topbar --}}
        <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/85 backdrop-blur">
            <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                <button type="button" class="btn-icon lg:hidden" x-on:click="sidebar = true" aria-label="Buka menu"><x-icon name="menu" /></button>

                <div class="min-w-0 flex-1">
                    @if ($user->isParent())
                        <livewire:portal.child-switcher />
                    @elseif ($year = \App\Models\AcademicYear::current())
                        <span class="hidden items-center gap-2 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700 sm:inline-flex">
                            <x-icon name="calendar" class="size-3.5" /> {{ $year->label }}
                        </span>
                    @endif
                </div>

                <livewire:notification-bell />

                <div x-data="{ open: false }" class="relative">
                    <button type="button" x-on:click="open = !open" class="flex items-center gap-3 rounded-xl p-1.5 pr-2 transition hover:bg-slate-100">
                        <x-avatar :name="$user->name" :src="$user->avatar_url" />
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
