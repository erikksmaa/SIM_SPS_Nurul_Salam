@props(['title' => null, 'kiosk' => false])
{{-- Tata letak polos tanpa sidebar: halaman pindai QR di HP pegawai & layar kios (kiosk = true). --}}
<!DOCTYPE html>
<html lang="id" @class(['h-full', 'bg-brand-900' => $kiosk])>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    @if ($kiosk)<meta name="theme-color" content="#3b2210">@endif
    <title>{{ filled($title) ? $title.' — ' : '' }}{{ setting('school_name', config('app.name')) }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body @class(['min-h-full antialiased', 'bg-brand-900 text-white overflow-hidden' => $kiosk, 'bg-kabut/60' => ! $kiosk])>
    {{ $slot }}
    @unless ($kiosk)<x-toaster />@endunless
    @livewireScripts
</body>
</html>
