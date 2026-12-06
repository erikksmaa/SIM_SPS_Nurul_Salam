{{--
    Foto polaroid miring dengan "selotip" di atasnya. Tanpa gambar → ilustrasi cadangan.

    Pemakaian: <x-site.polaroid :src="$url" caption="Market Day 2026" sub="Kepala Sekolah" tilt="left" icon="camera" />
    tilt: left | right | none
--}}
@props(['src' => null, 'alt' => '', 'caption' => null, 'sub' => null, 'tilt' => 'left', 'icon' => 'camera', 'tone' => 'krem', 'ratio' => 'aspect-[4/5]'])
<figure {{ $attributes->class([
    'relative bg-white p-3 pb-4 shadow-[0_14px_30px_rgba(42,30,24,0.16)] transition duration-300',
    '-rotate-2 motion-safe:hover:rotate-0' => $tilt === 'left',
    'rotate-2 motion-safe:hover:rotate-0' => $tilt === 'right',
]) }}>
    <span class="absolute -top-3 left-1/2 h-6 w-20 -translate-x-1/2 -rotate-2 bg-mentari/55 shadow-sm backdrop-blur-[1px]" aria-hidden="true"></span>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $alt }}" class="{{ $ratio }} w-full object-cover" loading="lazy">
    @else
        <x-site.illustration :icon="$icon" :tone="$tone" class="{{ $ratio }} w-full" />
    @endif
    @if ($caption)
        <figcaption class="mt-3 text-center">
            <span class="block font-display text-base font-semibold text-tinta">{{ $caption }}</span>
            @if ($sub)<span class="block text-sm text-slate-500">{{ $sub }}</span>@endif
        </figcaption>
    @endif
</figure>
