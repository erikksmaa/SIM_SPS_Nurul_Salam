@props(['title' => null, 'description' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Masuk' }} — {{ setting('school_name', config('app.name')) }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-white">
    <div class="grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
        <div class="relative hidden overflow-hidden bg-brand-800 lg:flex lg:flex-col lg:justify-between lg:p-12">
            <div class="pointer-events-none absolute inset-0 bg-kawung-light opacity-25"></div>
            <a href="{{ route('home') }}" class="relative flex items-center gap-3">
                <x-logo class="size-12" />
                <span class="font-display text-xl font-semibold text-white">{{ setting('school_full_name') }}</span>
            </a>
            <div class="relative max-w-md">
                <p class="font-display text-[2.6rem] leading-[1.1] font-semibold text-white">Satu tempat untuk menemani tumbuh kembang Ananda.</p>
                <p class="mt-5 text-brand-100/80">Guru mencatat kegiatan dan perkembangan, orang tua memantau dari rumah, sekolah mengelola administrasi dengan rapi.</p>
            </div>
            <div class="relative flex gap-3">
                <span class="size-3 rounded-full bg-mentari"></span>
                <span class="size-3 rounded-full bg-jambu"></span>
                <span class="size-3 rounded-full bg-langit"></span>
            </div>
        </div>
        <div class="flex items-center justify-center px-6 py-12">
            <div class="w-full max-w-sm">
                <a href="{{ route('home') }}" class="mb-10 flex items-center gap-3 lg:hidden">
                    <x-logo class="size-11 ring-1 ring-brand-100 rounded-2xl" />
                    <span class="font-display text-lg font-semibold text-brand-800">{{ setting('school_name') }}</span>
                </a>
                {{ $slot }}
            </div>
        </div>
    </div>
    <x-toaster />
    @livewireScripts
</body>
</html>
