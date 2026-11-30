@extends('print.layout', ['title' => strtoupper($plan->type).' '.$plan->theme])

@section('content')
    <h1 class="mt-6 text-center font-display text-xl font-semibold uppercase text-brand-900">
        {{ $plan->type === 'rppm' ? 'Rencana Pelaksanaan Pembelajaran Mingguan' : 'Rencana Pelaksanaan Pembelajaran Harian' }}
    </h1>
    <p class="text-center text-sm text-slate-600">{{ $plan->academicYear?->label }}</p>

    <table class="mt-6 w-full text-sm">
        <tr><td class="w-44 py-1 text-slate-500">Kelompok</td><td>{{ $plan->classGroup?->name }} ({{ $plan->classGroup?->age_range }})</td></tr>
        <tr><td class="py-1 text-slate-500">Tema / subtema</td><td>{{ $plan->theme }}{{ $plan->sub_theme ? ' / '.$plan->sub_theme : '' }}</td></tr>
        <tr><td class="py-1 text-slate-500">{{ $plan->type === 'rppm' ? 'Minggu / periode' : 'Hari, tanggal' }}</td>
            <td>{{ $plan->week_number ? 'Minggu ke-'.$plan->week_number.' · ' : '' }}{{ $plan->type === 'rpph' ? tanggal($plan->start_date, 'l, d F Y') : tanggal($plan->start_date, 'd M').' – '.tanggal($plan->end_date, 'd F Y') }}</td></tr>
    </table>

    @if ($indicators->isNotEmpty())
        <h2 class="mt-6 font-semibold">Indikator perkembangan</h2>
        <table class="mt-2 w-full border-collapse text-sm">
            @foreach ($indicators->groupBy(fn ($i) => $i->aspect?->name) as $aspect => $items)
                <tr>
                    <td class="w-48 border border-slate-300 px-2 py-1 align-top font-semibold">{{ $aspect }}</td>
                    <td class="border border-slate-300 px-2 py-1"><ul class="list-disc pl-4">@foreach ($items as $i)<li>{{ $i->description }}</li>@endforeach</ul></td>
                </tr>
            @endforeach
        </table>
    @endif

    @foreach (['objectives' => 'Tujuan pembelajaran', 'materials' => 'Alat & bahan', 'opening' => 'Kegiatan pembuka', 'core' => 'Kegiatan inti', 'closing' => 'Kegiatan penutup', 'assessment' => 'Rencana penilaian'] as $field => $label)
        @if ($plan->{$field})
            <h2 class="mt-5 font-semibold">{{ $label }}</h2>
            <p class="mt-1 whitespace-pre-line text-sm leading-relaxed">{{ $plan->{$field} }}</p>
        @endif
    @endforeach

    <div class="mt-12 grid grid-cols-2 text-center text-sm">
        <div>
            <p>Mengetahui,<br>Kepala Sekolah</p>
            <div class="flex h-16 items-center justify-center">@if ($plan->status === 'approved')<span class="text-xs font-bold text-brand-800">DISETUJUI {{ tanggal($plan->reviewed_at, 'd/m/Y') }}</span>@endif</div>
            <p class="mx-auto w-48 border-t border-slate-400 pt-1 font-semibold">{{ $plan->reviewer?->name ?? setting('headmaster_name') }}</p>
        </div>
        <div>
            <p>{{ setting('regency', 'Pekalongan') }}, {{ tanggal($plan->created_at) }}<br>Guru Kelompok</p>
            <div class="h-16"></div>
            <p class="mx-auto w-48 border-t border-slate-400 pt-1 font-semibold">{{ $plan->creator?->name }}</p>
        </div>
    </div>
@endsection
