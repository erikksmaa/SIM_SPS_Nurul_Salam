{{--
    Kartu kertas tempel (sticky-note) miring berwarna pastel, untuk testimoni.

    Pemakaian: <x-site.sticky-note :quote="$t->content" :name="$t->name" :role="$t->relation" color="kuning" tilt="left" />
    color: kuning | hijau | jambu | biru
--}}
@props(['quote', 'name', 'role' => null, 'color' => 'kuning', 'tilt' => 'left'])
@php
    $colors = [
        'kuning' => 'bg-mentari-soft',
        'hijau' => 'bg-[#e9efe6]',
        'jambu' => 'bg-jambu-soft',
        'biru' => 'bg-langit-soft',
    ];
@endphp
<figure {{ $attributes->class([
    'relative flex h-full flex-col rounded-sm p-6 pt-8 shadow-[0_12px_24px_rgba(42,30,24,0.12)] transition duration-300',
    $colors[$color] ?? $colors['kuning'],
    '-rotate-1 motion-safe:hover:rotate-0' => $tilt === 'left',
    'rotate-1 motion-safe:hover:rotate-0' => $tilt === 'right',
]) }}>
    <span class="absolute -top-3 left-1/2 h-6 w-20 -translate-x-1/2 rotate-1 bg-mentari/55 shadow-sm" aria-hidden="true"></span>
    <x-icon name="quote" class="size-8 text-tinta/20" />
    <blockquote class="mt-2 flex-1 text-[1.0625rem] leading-relaxed text-tinta">{{ $quote }}</blockquote>
    <figcaption class="mt-6 flex items-center gap-3">
        <x-site.person :name="$name" size="sm" />
        <span>
            <span class="block font-semibold text-tinta">{{ $name }}</span>
            @if ($role)<span class="block text-sm text-slate-500">{{ $role }}</span>@endif
        </span>
    </figcaption>
</figure>
