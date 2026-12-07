{{--
    Layout website publik. SEO per halaman: title, description (maks. 160 karakter), image (URL gambar Open Graph),
    type (website/article), noindex. Data terstruktur schema.org dikirim halaman lewat @push('head').
--}}
@props(['title' => null, 'description' => null, 'image' => null, 'type' => 'website', 'noindex' => false])
@php
    $siteName = setting('school_full_name', setting('school_name', 'SPS Nurul Salam'));
    $pageTitle = filled($title) ? $title.' — '.$siteName : $siteName;
    $metaDescription = \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish(strip_tags((string) ($description ?: setting('hero_subtitle')))), 160);
    $ogImage = $image ?: (setting('logo') ? \Illuminate\Support\Facades\Storage::url(setting('logo')) : asset('favicon.svg'));
    $ogImage = \Illuminate\Support\Str::startsWith($ogImage, ['http://', 'https://']) ? $ogImage : url($ogImage);
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    @if ($noindex)<meta name="robots" content="noindex, follow">@endif
    <link rel="canonical" href="{{ url()->current() }}">
    <meta name="theme-color" content="#2e1d12">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="{{ $type }}">
    <meta property="og:title" content="{{ $title ?? $siteName }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('head')
</head>
<body class="site flex min-h-screen flex-col bg-white pb-[calc(3.75rem+env(safe-area-inset-bottom))] text-tinta md:pb-0">
    <a href="#konten" class="sr-only z-[70] rounded-full bg-brand-800 px-4 py-2 font-semibold text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Lewati ke konten</a>

    <x-site.topbar />
    <x-site.navbar />

    <main id="konten" class="flex-1">
        {{ $slot }}
    </main>

    <x-site.footer />
    <x-site.wa-float />
    <x-site.bottom-nav />
    <x-site.lightbox />
    <x-site.search-modal />

    <x-toaster />
    @livewireScripts
</body>
</html>
