{{--
    Ilustrasi cadangan bila konten belum punya gambar: panel warna + pola titik + ikon Lucide besar
    di dalam lingkaran putih. Tidak memakai gambar apa pun dari luar.

    Pemakaian: <x-site.illustration icon="newspaper" tone="biru" class="aspect-[16/10] w-full rounded-3xl" />
    tone: krem | kuning | coklat | biru | jambu | hijau
--}}
@props(['icon' => 'sparkles', 'tone' => 'krem', 'label' => null])
@php
    $tones = [
        'krem' => ['bg-krem', 'text-brand-600'],
        'kuning' => ['bg-mentari-soft', 'text-amber-600'],
        'coklat' => ['bg-brand-100', 'text-brand-700'],
        'biru' => ['bg-langit-soft', 'text-langit'],
        'jambu' => ['bg-jambu-soft', 'text-jambu'],
        'hijau' => ['bg-[#e9efe6]', 'text-[#3d6646]'],
    ];
    [$panel, $ink] = $tones[$tone] ?? $tones['krem'];
@endphp
<div {{ $attributes->class(['relative flex items-center justify-center overflow-hidden bg-titik-coklat', $panel]) }}
     @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif>
    <span class="absolute -right-6 -bottom-6 size-24 rounded-full bg-white/45"></span>
    <span class="absolute -top-4 -left-4 size-14 rounded-full bg-white/35"></span>
    <span class="relative flex aspect-square w-1/3 max-w-28 min-w-14 items-center justify-center rounded-full bg-white/80 shadow-sm {{ $ink }}">
        <x-icon :name="$icon" class="size-1/2" />
    </span>
</div>
