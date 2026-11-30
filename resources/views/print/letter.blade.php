@extends('print.layout', ['title' => $letter->subject])

@section('content')
    @if ($letter->status !== 'issued')
        <div class="no-print mt-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-center text-sm text-amber-800">
            Pratinjau — surat belum disahkan kepala sekolah, nomor surat belum terbit.
        </div>
    @endif

    <table class="mt-6 text-sm">
        <tr><td class="w-24 py-0.5">Nomor</td><td class="px-2">:</td><td class="font-semibold">{{ $letter->number ?? '…/…/'.setting('letter_code', 'SPS-NS').'/…/'.now()->year }}</td></tr>
        <tr><td class="py-0.5">Lampiran</td><td class="px-2">:</td><td>{{ $letter->attachment ? '1 berkas' : '-' }}</td></tr>
        <tr><td class="py-0.5">Perihal</td><td class="px-2">:</td><td class="font-semibold">{{ $letter->subject }}</td></tr>
    </table>

    @if ($letter->counterpart)
        <p class="mt-6 text-sm">Kepada<br><span class="font-semibold">{{ $letter->counterpart }}</span><br>di tempat</p>
    @endif

    <h1 class="mt-8 text-center font-display text-lg font-semibold uppercase underline">{{ $letter->type_label }}</h1>

    <div class="mt-6 text-justify text-sm leading-relaxed">
        @foreach (preg_split('/\n{2,}/', trim($letter->body)) as $paragraph)
            <p class="mb-3">{!! nl2br(e($paragraph)) !!}</p>
        @endforeach
    </div>

    <div class="mt-12 flex justify-end text-center text-sm">
        <div class="w-64">
            <p>{{ setting('regency', 'Pekalongan') }}, {{ tanggal($letter->letter_date) }}<br>Kepala Sekolah</p>
            <div class="flex h-20 items-center justify-center">
                @if ($letter->status === 'issued')
                    <span class="rounded-lg border-2 border-brand-700 px-3 py-1 text-xs font-bold text-brand-800">DISAHKAN SECARA ELEKTRONIK</span>
                @endif
            </div>
            <p class="border-t border-slate-400 pt-1 font-semibold">{{ $letter->approver?->name ?? setting('headmaster_name', '........................') }}</p>
        </div>
    </div>

    @if ($letter->status === 'issued')
        <p class="mt-10 text-center text-xs text-slate-400">Disahkan {{ tanggal($letter->approved_at, 'd F Y H:i') }} melalui Sistem Informasi {{ setting('school_name', config('app.name')) }}. Nomor verifikasi: {{ $letter->number }}</p>
    @endif
@endsection
