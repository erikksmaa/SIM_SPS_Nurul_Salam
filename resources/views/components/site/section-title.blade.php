{{--
    Judul seksi publik (28–32 px) dengan coretan kuning pendek di bawahnya, pengantar opsional,
    dan tautan "Lihat semua ›" di kanan.

    Pemakaian: <x-site.section-title title="Berita terbaru" lead="..." :href="route('news.index')" link="Lihat semua" />
    Varian gelap (di atas latar coklat tua): dark
--}}
@props(['title', 'lead' => null, 'href' => null, 'link' => 'Lihat semua', 'as' => 'h2', 'dark' => false])
<div {{ $attributes->class(['flex flex-wrap items-end justify-between gap-x-6 gap-y-3']) }}>
    <div class="max-w-2xl">
        <{{ $as }} @class(['font-display text-[1.75rem] leading-tight font-bold sm:text-[2rem]', 'text-brand-900' => ! $dark, 'text-white' => $dark])>
            <span class="relative inline-block pb-2">
                {{ $title }}
                <svg class="absolute bottom-0 left-0 h-2.5 w-[72px]" viewBox="0 0 72 10" preserveAspectRatio="none" fill="none" aria-hidden="true"><path d="M2 6c10-4 20-5 30-2s22 4 38-1" stroke="#F5B52E" stroke-width="4" stroke-linecap="round"/></svg>
            </span>
        </{{ $as }}>
        @if ($lead)<p @class(['mt-3 text-lg', 'text-slate-600' => ! $dark, 'text-brand-100/85' => $dark])>{{ $lead }}</p>@endif
    </div>
    @if ($href)
        <a href="{{ $href }}" @class(['group inline-flex items-center gap-1 text-sm font-bold', 'text-brand-800 hover:text-brand-600' => ! $dark, 'text-mentari hover:text-white' => $dark])>
            {{ $link }} <x-icon name="chevron-right" class="size-4 transition-transform motion-safe:group-hover:translate-x-0.5" />
        </a>
    @endif
</div>
