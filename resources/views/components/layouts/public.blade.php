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
<body class="site flex min-h-screen flex-col bg-white text-tinta">
    <a href="#konten" class="sr-only z-[70] rounded-full bg-brand-800 px-4 py-2 font-semibold text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Lewati ke konten</a>

    <x-site.topbar />
    <x-site.navbar />

    <main id="konten" class="flex-1">
        {{ $slot }}
    </main>

    <x-site.footer />
    <x-site.wa-float />
    <x-site.lightbox />

    <x-toaster />
    @livewireScripts
</body>
</html>
