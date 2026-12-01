{{--
    Pil filter kategori dengan angka jumlah. Jumlah 0 tampil redup.
    Pemakaian: <x-site.chip-filter label="Gizi" :count="3" :active="$kategori === 'gizi'" wire:click="..." /> atau dengan :href.
--}}
@props(['label', 'count' => null, 'active' => false, 'href' => null])
@php $isEmpty = $count === 0; @endphp
<{{ $href ? 'a' : 'button' }} @if ($href) href="{{ $href }}" @else type="button" @endif
    @if ($active) aria-current="true" @endif
    {{ $attributes->class([
        'inline-flex shrink-0 items-center gap-1.5 rounded-full px-4 py-2 text-sm font-semibold whitespace-nowrap transition',
        'bg-brand-800 text-white shadow-sm' => $active,
        'bg-krem text-slate-700 ring-1 ring-krem-tua hover:bg-white hover:text-brand-800' => ! $active && ! $isEmpty,
        'bg-krem/60 text-slate-400 ring-1 ring-krem-tua' => ! $active && $isEmpty,
    ]) }}>
    {{ $label }}
    @if ($count !== null)
        <span @class(['font-bold', 'text-white/70' => $active, 'text-slate-400' => ! $active])>{{ $count }}</span>
    @endif
</{{ $href ? 'a' : 'button' }}>
