@extends('print.layout', ['title' => 'Kuitansi '.$payment->receipt_number])

@section('content')
    @php $inv = $payment->invoice; @endphp
    <div class="mt-6 flex items-start justify-between">
        <div>
            <h1 class="font-display text-2xl font-semibold uppercase text-brand-900">Kuitansi Pembayaran</h1>
            <p class="text-sm text-slate-600">No. {{ $payment->receipt_number }}</p>
        </div>
        <span class="rounded-lg border-2 border-emerald-600 px-3 py-1 text-sm font-bold text-emerald-700">{{ $inv->status === 'paid' ? 'LUNAS' : 'PEMBAYARAN SEBAGIAN' }}</span>
    </div>

    <table class="mt-8 w-full text-sm">
        <tr><td class="w-48 py-1.5 text-slate-500">Telah diterima dari</td><td class="font-semibold">Wali dari {{ $inv->payer_name }}</td></tr>
        <tr><td class="py-1.5 text-slate-500">Nama anak / kelompok</td><td>{{ $inv->payer_name }}{{ $inv->student?->classGroup ? ' · '.$inv->student->classGroup->name : '' }}</td></tr>
        <tr><td class="py-1.5 text-slate-500">Untuk pembayaran</td><td>{{ $inv->title }} <span class="text-slate-500">({{ $inv->number }})</span></td></tr>
        <tr><td class="py-1.5 text-slate-500">Metode</td><td>{{ ucfirst($payment->method) }} · {{ tanggal($payment->paid_at) }}</td></tr>
    </table>

    <div class="mt-6 rounded-xl bg-brand-50 px-6 py-5">
        <p class="text-sm text-brand-800">Jumlah</p>
        <p class="font-display text-3xl font-semibold text-brand-900">{{ rupiah($payment->amount) }}</p>
    </div>

    <table class="mt-6 w-full text-sm">
        <tr><td class="py-1 text-slate-500">Total tagihan</td><td class="text-right">{{ rupiah($inv->total) }}</td></tr>
        <tr><td class="py-1 text-slate-500">Total terbayar</td><td class="text-right">{{ rupiah($inv->paid_amount) }}</td></tr>
        <tr class="font-semibold"><td class="py-1">Sisa tagihan</td><td class="text-right">{{ rupiah($inv->remaining) }}</td></tr>
    </table>

    <div class="mt-12 flex justify-end text-center text-sm">
        <div class="w-56">
            <p>{{ setting('regency', 'Pekalongan') }}, {{ tanggal($payment->verified_at) }}<br>Bendahara</p>
            <div class="h-16"></div>
            <p class="border-t border-slate-400 pt-1 font-semibold">{{ $payment->verifier?->name }}</p>
        </div>
    </div>
    <p class="mt-10 text-center text-xs text-slate-400">Kuitansi ini diterbitkan otomatis oleh sistem dan sah tanpa tanda tangan basah. Verifikasi: {{ $payment->receipt_number }}</p>
@endsection
