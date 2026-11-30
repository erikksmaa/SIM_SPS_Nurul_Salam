<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Kartu QR Presensi Pegawai</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page { size: A4; margin: 10mm; }
        .id-card { width: 85.6mm; height: 54mm; break-inside: avoid; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .sheet { display: grid; grid-template-columns: repeat(2, 85.6mm); gap: 4mm 6mm; justify-content: center; }
    </style>
</head>
<body class="bg-slate-100 print:bg-white">
    <div class="no-print sticky top-0 z-10 flex flex-wrap items-center justify-center gap-3 bg-tinta px-4 py-3 text-sm text-white">
        <span>{{ $staff->count() }} kartu · cetak di kertas tebal (art carton) skala 100%, lalu laminasi.</span>
        <button onclick="window.print()" class="btn btn-warning btn-sm">Cetak</button>
    </div>

    <div class="sheet mx-auto my-8 print:my-0">
        @foreach ($staff as $u)
            <article class="id-card relative flex overflow-hidden rounded-[3mm] bg-white ring-1 ring-slate-300 print:ring-slate-400">
                <div class="flex w-[52mm] flex-col justify-between bg-brand-800 p-[3.5mm] text-white">
                    <div class="flex items-center gap-[2mm]">
                        <x-logo class="size-[8mm]" />
                        <p class="text-[7pt] font-semibold leading-tight">{{ setting('school_full_name', setting('school_name')) }}</p>
                    </div>
                    <div class="flex items-center gap-[2.5mm]">
                        <x-avatar :name="$u->name" :src="$u->avatar_url" size="size-[13mm]" class="ring-2 ring-white/70" />
                        <div class="min-w-0">
                            <p class="text-[9pt] font-bold leading-tight">{{ $u->name }}</p>
                            <p class="mt-[0.5mm] text-[6.5pt] leading-tight text-brand-100">{{ $u->employee?->position ?? $u->role_label }}</p>
                            @if ($u->employee?->nip && $u->employee->nip !== '-')<p class="text-[6pt] text-brand-100/80">NIP {{ $u->employee->nip }}</p>@endif
                        </div>
                    </div>
                    <p class="text-[5.5pt] leading-tight text-brand-100/80">Kartu presensi pegawai · pindai di kios lewat tombol “Pindai kartu”. Jangan dipinjamkan.</p>
                </div>
                <div class="flex flex-1 flex-col items-center justify-center p-[2mm]">
                    <img data-qr="{{ $u->activeQrCard->payload() }}" data-qr-size="300" data-qr-auto alt="QR presensi {{ $u->name }}" class="size-[30mm]">
                    <p class="mt-[1mm] text-center text-[5.5pt] text-slate-500">Terbit {{ tanggal($u->activeQrCard->issued_at, 'd/m/Y') }}</p>
                </div>
            </article>
        @endforeach
    </div>
</body>
</html>
