{{-- Blok tanggal: angka besar Fredoka + bulan kecil jambu. Dipakai pengumuman & agenda. --}}
@props(['date', 'size' => 'md'])
@php $date = \Illuminate\Support\Carbon::parse($date); @endphp
<time datetime="{{ $date->toDateString() }}" {{ $attributes->class([
    'flex shrink-0 flex-col items-center justify-center rounded-2xl bg-white leading-none ring-1 ring-krem-tua',
    'w-16 py-2.5' => $size === 'md',
    'w-12 py-2' => $size === 'sm',
]) }}>
    <span @class(['font-display font-bold text-tinta', 'text-3xl' => $size === 'md', 'text-xl' => $size === 'sm'])>{{ $date->format('d') }}</span>
    <span class="mt-1 text-[11px] font-bold tracking-wide text-jambu uppercase">{{ $date->translatedFormat('M') }}</span>
</time>
