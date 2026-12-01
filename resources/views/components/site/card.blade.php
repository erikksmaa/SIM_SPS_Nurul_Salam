{{-- Kartu publik: radius 24px, garis tipis krem, tanpa bayangan berat; naik 2px saat hover. --}}
@props(['as' => 'article', 'hover' => true])
<{{ $as }} {{ $attributes->class([
    'rounded-3xl border border-krem-tua bg-white',
    'transition duration-200 motion-safe:hover:-translate-y-0.5 hover:border-brand-200' => $hover,
]) }}>{{ $slot }}</{{ $as }}>
