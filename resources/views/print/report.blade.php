@extends('print.layout', ['title' => 'Laporan Perkembangan '.$report->student->name])

@section('content')
    @php $s = $report->student; $att = $report->summary['attendance'] ?? []; $g = $report->summary['growth_last'] ?? []; @endphp
    <h1 class="mt-6 text-center font-display text-lg font-semibold uppercase">Laporan Perkembangan Anak</h1>
    <p class="text-center text-sm">{{ $report->academicYear->label }}</p>

    <table class="mt-6 w-full text-sm">
        <tr><td class="w-40 py-0.5">Nama anak</td><td>: <strong>{{ $s->name }}</strong></td><td class="w-32">Kelompok</td><td>: {{ $s->classGroup?->name }}</td></tr>
        <tr><td class="py-0.5">NIS</td><td>: {{ $s->nis }}</td><td>Usia</td><td>: {{ umur($s->birth_date, $report->academicYear->end_date) }}</td></tr>
        <tr><td class="py-0.5">Orang tua / wali</td><td colspan="3">: {{ $s->guardians->pluck('name')->implode(' / ') }}</td></tr>
    </table>

    @foreach ($aspects as $i => $aspect)
        <section class="mt-5 break-inside-avoid">
            <h2 class="rounded-md bg-brand-50 px-3 py-1.5 text-sm font-semibold text-brand-900">{{ $i + 1 }}. {{ $aspect->name }}</h2>
            <p class="mt-2 px-3 text-justify text-sm leading-relaxed whitespace-pre-line">{{ $report->narratives[$aspect->code] ?? '-' }}</p>
        </section>
    @endforeach

    <section class="mt-5 grid grid-cols-2 gap-6 break-inside-avoid text-sm">
        <div>
            <h2 class="rounded-md bg-brand-50 px-3 py-1.5 font-semibold text-brand-900">Kehadiran</h2>
            <table class="mt-2 w-full"><tr><td class="px-3">Hadir</td><td>: {{ $att['H'] ?? 0 }} hari</td></tr><tr><td class="px-3">Sakit</td><td>: {{ $att['S'] ?? 0 }} hari</td></tr><tr><td class="px-3">Izin</td><td>: {{ $att['I'] ?? 0 }} hari</td></tr><tr><td class="px-3">Tanpa keterangan</td><td>: {{ $att['A'] ?? 0 }} hari</td></tr></table>
        </div>
        <div>
            <h2 class="rounded-md bg-brand-50 px-3 py-1.5 font-semibold text-brand-900">Pertumbuhan</h2>
            <table class="mt-2 w-full"><tr><td class="px-3">Berat badan</td><td>: {{ $g['weight'] ?? '-' }} kg</td></tr><tr><td class="px-3">Tinggi badan</td><td>: {{ $g['height'] ?? '-' }} cm</td></tr><tr><td class="px-3">Lingkar kepala</td><td>: {{ $g['head_circumference'] ?? '-' }} cm</td></tr></table>
        </div>
    </section>

    @foreach (['Catatan guru' => $report->teacher_note, 'Saran pendampingan di rumah' => $report->home_recommendation] as $label => $text)
        @if ($text)
            <section class="mt-5 break-inside-avoid">
                <h2 class="rounded-md bg-brand-50 px-3 py-1.5 text-sm font-semibold text-brand-900">{{ $label }}</h2>
                <p class="mt-2 px-3 text-sm leading-relaxed whitespace-pre-line">{{ $text }}</p>
            </section>
        @endif
    @endforeach

    <div class="mt-10 grid grid-cols-3 gap-4 break-inside-avoid text-center text-sm">
        <div><p>Orang tua / wali</p><div class="h-20"></div><p class="border-t border-slate-400 pt-1">( ................................ )</p></div>
        <div><p>Guru kelompok</p><div class="h-20"></div><p class="border-t border-slate-400 pt-1 font-semibold">{{ $report->teacher?->name }}</p></div>
        <div>
            <p>{{ setting('regency', 'Pekalongan') }}, {{ tanggal($report->approved_at ?? now()) }}<br>Kepala sekolah</p>
            <div class="flex h-16 items-center justify-center">@if ($report->approved_at)<span class="rounded border-2 border-brand-600 px-2 py-0.5 text-xs font-bold text-brand-700 -rotate-6">DISAHKAN</span>@endif</div>
            <p class="border-t border-slate-400 pt-1 font-semibold">{{ $report->approver?->name ?? setting('headmaster_name') }}</p>
        </div>
    </div>
@endsection
