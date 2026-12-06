{{-- Kartu publik (tema Cokelat hangat): latar krim di atas halaman putih, tanpa bayangan berat; naik 2px saat hover. --}}
@props(['as' => 'article', 'hover' => true])
<{{ $as }} {{ $attributes->class([
    'rounded-[1.75rem] border border-krim bg-krim',
    'transition duration-200 motion-safe:hover:-translate-y-0.5 hover:border-pasir' => $hover,
]) }}>{{ $slot }}</{{ $as }}>
