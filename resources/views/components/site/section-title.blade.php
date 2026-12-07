{{--
    Judul seksi publik (tema Cokelat hangat): label kecil (eyebrow) opsional, judul besar, pengantar opsional,
    dan tautan "Lihat semua →" di kanan.

    Pemakaian: <x-site.section-title eyebrow="Kabar sekolah" title="Berita terbaru" lead="..." :href="route('news.index')" link="Lihat semua" />
    Varian gelap (di atas latar kakao): dark
--}}
@props(['title', 'eyebrow' => null, 'lead' => null, 'href' => null, 'link' => 'Lihat semua', 'as' => 'h2', 'dark' => false])
<div {{ $attributes->class(['flex flex-wrap items-end justify-between gap-x-6 gap-y-2']) }}>
    <div class="max-w-2xl">
        @if ($eyebrow)<p @class(['mb-2 text-xs font-extrabold sm:mb-3 sm:text-sm tracking-[0.08em] uppercase', 'text-label' => ! $dark, 'text-madu' => $dark])>{{ $eyebrow }}</p>@endif
        <{{ $as }} @class(['text-[1.75rem] leading-[1.08] font-extrabold sm:text-[2.25rem] lg:text-[2.75rem]', 'text-kakao' => ! $dark, 'text-krim' => $dark])>{{ $title }}</{{ $as }}>
        @if ($lead)<p @class(['mt-2 text-[0.9375rem] sm:mt-3 sm:text-lg', 'text-redup' => ! $dark, 'text-latte' => $dark])>{{ $lead }}</p>@endif
    </div>
    @if ($href)
        <a href="{{ $href }}" @class(['group inline-flex items-center gap-1.5 text-sm font-extrabold sm:text-base', 'text-cokelat hover:text-kakao' => ! $dark, 'text-madu hover:text-krim' => $dark])>
            {{ $link }} <x-icon name="arrow-right" class="size-4 transition-transform motion-safe:group-hover:translate-x-0.5" />
        </a>
    @endif
</div>
