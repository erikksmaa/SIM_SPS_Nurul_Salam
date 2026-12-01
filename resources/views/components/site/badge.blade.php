{{-- Pil kecil bergaris tipis per kategori. Warna: kuning, merah (mis. "Penting"), hijau, biru, coklat, ungu, abu. --}}
@props(['color' => 'coklat'])
@php
    $colors = [
        'kuning' => 'border-amber-300 bg-mentari-soft/60 text-amber-800',
        'merah' => 'border-rose-300 bg-rose-50 text-rose-700',
        'hijau' => 'border-emerald-300 bg-emerald-50 text-emerald-800',
        'biru' => 'border-sky-300 bg-langit-soft/60 text-sky-800',
        'coklat' => 'border-brand-200 bg-brand-50 text-brand-700',
        'ungu' => 'border-violet-300 bg-violet-50 text-violet-700',
        'abu' => 'border-slate-300 bg-slate-50 text-slate-600',
    ];
@endphp
<span {{ $attributes->class(['inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold', $colors[$color] ?? $colors['coklat']]) }}>{{ $slot }}</span>
