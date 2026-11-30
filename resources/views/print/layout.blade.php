<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Cetak' }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4; margin: 16mm 14mm; }
        body { font-size: 11pt; }
    </style>
</head>
<body class="bg-slate-100 print:bg-white">
    <div class="no-print sticky top-0 z-10 flex items-center justify-center gap-3 bg-tinta px-4 py-3 text-sm text-white">
        <span>Gunakan tombol cetak lalu pilih "Simpan sebagai PDF" untuk mengunduh.</span>
        <button onclick="window.print()" class="btn btn-warning btn-sm">Cetak / Unduh PDF</button>
    </div>
    <div class="mx-auto my-8 max-w-[210mm] bg-white p-[14mm] shadow-sm print:m-0 print:max-w-none print:p-0 print:shadow-none">
        {{-- Kop surat --}}
        <header class="flex items-center gap-4 border-b-[3px] border-double border-brand-800 pb-4">
            <x-logo class="size-16" />
            <div class="flex-1 text-center">
                <p class="font-display text-xl font-semibold uppercase text-brand-900">{{ setting('school_full_name') }}</p>
                <p class="text-sm">NPSN {{ setting('npsn') }} · {{ setting('level') }}</p>
                <p class="text-xs text-slate-600">{{ setting('address') }} · Telp. {{ setting('phone') }} · {{ setting('email') }}</p>
            </div>
            <div class="size-16"></div>
        </header>
        @yield('content')
    </div>
</body>
</html>
