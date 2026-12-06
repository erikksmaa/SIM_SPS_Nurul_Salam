{{--
    Halaman error bergaya website publik. Sengaja berdiri sendiri (tanpa navbar/menu dari database)
    supaya tetap tampil walau database atau layanan lain sedang bermasalah.
--}}
@php
    $schoolName = rescue(fn () => setting('school_name', 'SPS Nurul Salam'), 'SPS Nurul Salam', false);
    $phone = rescue(fn () => setting('phone'), null, false);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') — {{ $schoolName }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css'])
</head>
<body class="site flex min-h-screen flex-col bg-white text-tinta">
    <header class="border-b border-dashed border-brand-200/80 bg-white">
        <div class="mx-auto flex h-18 max-w-7xl items-center px-4 sm:px-6 lg:px-8">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <img src="{{ asset('favicon.svg') }}" alt="" class="size-10">
                <span class="font-display text-lg font-bold tracking-wide text-brand-800 uppercase">{{ $schoolName }}</span>
            </a>
        </div>
    </header>

    <main class="relative flex-1 overflow-hidden bg-buku-tulis">
        <span class="pointer-events-none absolute inset-y-0 left-3 w-0.5 bg-margin sm:left-5 lg:left-8" aria-hidden="true"></span>
        <svg class="pointer-events-none absolute right-[8%] bottom-10 hidden w-36 md:block" viewBox="0 0 120 64" fill="none" stroke-width="8" stroke-linecap="round" aria-hidden="true">
            <path d="M12 60a48 48 0 0 1 96 0" stroke="#f6b7c8"/>
            <path d="M24 60a36 36 0 0 1 72 0" stroke="#fbdd8f"/>
            <path d="M36 60a24 24 0 0 1 48 0" stroke="#b5d8f1"/>
        </svg>

        <div class="relative mx-auto grid max-w-5xl items-center gap-10 px-4 py-16 pl-10 sm:px-6 sm:pl-14 md:grid-cols-[1.3fr_1fr] lg:py-24">
            <div>
                <p class="font-display text-7xl leading-none font-bold text-mentari sm:text-8xl">@yield('code')</p>
                <h1 class="mt-5 font-display text-[2rem] leading-tight font-bold text-brand-900 sm:text-5xl">@yield('heading')</h1>
                <p class="mt-5 max-w-lg text-lg text-slate-600">@yield('message')</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    @section('actions')
                        <a href="{{ url('/') }}" class="btn-dark-pill">Kembali ke beranda</a>
                        <button type="button" onclick="history.length > 1 ? history.back() : location.assign('{{ url('/') }}')" class="btn-outline-pill">Halaman sebelumnya</button>
                    @show
                </div>
                @if ($phone)
                    <p class="mt-8 text-sm text-slate-500">Butuh bantuan? Hubungi sekolah di {{ $phone }}.</p>
                @endif
            </div>
            <div class="relative mx-auto w-full max-w-xs" aria-hidden="true">
                <div class="relative flex aspect-square items-center justify-center overflow-hidden rounded-[2.5rem] bg-mentari-soft bg-titik-coklat">
                    <span class="absolute -right-8 -bottom-8 size-32 rounded-full bg-white/50"></span>
                    <span class="absolute -top-6 -left-6 size-20 rounded-full bg-white/40"></span>
                    <span class="relative flex size-36 items-center justify-center rounded-full bg-white/85 text-amber-600 shadow-sm">
                        <x-icon :name="trim($__env->yieldContent('icon')) ?: 'circle-help'" class="size-16" />
                    </span>
                </div>
            </div>
        </div>
    </main>

    <footer class="bg-brand-900 py-5 text-center text-sm text-brand-100/80">© {{ date('Y') }} {{ $schoolName }}</footer>
</body>
</html>
