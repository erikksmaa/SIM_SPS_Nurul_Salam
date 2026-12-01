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
<body class="min-h-screen bg-[#f8f3ee]">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-12">
        <a href="{{ route('home') }}" class="mb-6 flex flex-col items-center gap-3 text-center">
            <span class="flex size-16 items-center justify-center rounded-2xl bg-white p-1.5 shadow-md ring-4 ring-brand-100">
                <x-logo class="size-full" />
            </span>
            <span class="font-display text-xl font-semibold text-brand-800">{{ setting('school_name', 'SPS Nurul Salam') }}</span>
        </a>

        <div class="card w-full max-w-md p-7 sm:p-9">
            {{ $slot }}
        </div>

        <a href="{{ route('home') }}" class="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-brand-700">
            <x-icon name="arrow-left" class="size-4" /> Kembali ke website sekolah
        </a>
    </div>
    <x-toaster />
    @livewireScripts
</body>
</html>
