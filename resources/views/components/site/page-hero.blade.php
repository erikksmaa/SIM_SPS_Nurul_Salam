{{--
    Hero halaman ringkas (tema Cokelat hangat): latar kakao, breadcrumb, label kecil (eyebrow), judul besar
    dengan kata terakhir berwarna madu, pengantar, dan slot opsional (cari/tab/filter).

    current: teks breadcrumb terakhir bila berbeda dari judul (mis. nama tab).
    eyebrow: label kecil di atas judul; bawaan = bagian breadcrumb terakhir atau "SPS Nurul Salam".
    Pemakaian: <x-site.page-hero title="Berita & artikel" lead="..." :breadcrumbs="['Informasi' => null]">...</x-site.page-hero>
--}}
@props(['title', 'lead' => null, 'breadcrumbs' => [], 'current' => null, 'eyebrow' => null])
@php
    $words = preg_split('/\s+/u', trim($title));
    $lastWord = count($words) > 1 ? array_pop($words) : null;
    $eyebrow ??= array_key_last($breadcrumbs) ?? setting('school_name', 'SPS Nurul Salam');
@endphp
<section {{ $attributes->merge(['class' => 'relative overflow-hidden bg-kakao text-krim']) }}>
    <div class="pointer-events-none absolute inset-0" aria-hidden="true">
        <span class="absolute -top-24 -right-20 size-56 rounded-full bg-cokelat/60 sm:size-80"></span>
        <span class="absolute right-40 -bottom-16 hidden size-40 rounded-full border-[14px] border-kakao-garis md:block"></span>
        <span class="absolute top-10 right-1/3 hidden size-3 rounded-full bg-madu md:block"></span>
    </div>

    <div class="relative mx-auto max-w-7xl px-4 pt-5 pb-7 sm:px-6 sm:pt-8 sm:pb-10 lg:px-8 lg:pt-10 lg:pb-14">
        <nav aria-label="Breadcrumb">
            <ol class="flex flex-wrap items-center gap-1.5 text-xs font-semibold text-latte sm:text-sm">
                <li><a href="{{ route('home') }}" class="hover:text-madu">Beranda</a></li>
                @foreach ($breadcrumbs as $label => $url)
                    <li class="flex items-center gap-1.5">
                        <x-icon name="chevron-right" class="size-3.5 text-latte/60" />
                        @if ($url)<a href="{{ $url }}" class="hover:text-madu">{{ $label }}</a>@else<span>{{ $label }}</span>@endif
                    </li>
                @endforeach
                <li class="flex items-center gap-1.5">
                    <x-icon name="chevron-right" class="size-3.5 text-latte/60" />
                    <span class="text-krim" aria-current="page">{{ $current ?? $title }}</span>
                </li>
            </ol>
        </nav>

        <p class="mt-4 text-xs font-extrabold tracking-[0.08em] text-madu uppercase sm:mt-6 sm:text-sm">{{ $eyebrow }}</p>
        <h1 class="mt-2 max-w-4xl text-[2rem] text-krim sm:mt-3 sm:text-[2.75rem] lg:text-[3.5rem]">
            {{ implode(' ', $words) }}@if ($lastWord) <span class="text-madu">{{ $lastWord }}</span>@endif
        </h1>

        @if ($lead)<p class="mt-3 max-w-2xl text-[0.9375rem] leading-relaxed text-latte sm:mt-4 sm:text-lg">{{ $lead }}</p>@endif

        @if ($slot->isNotEmpty())<div class="mt-5 sm:mt-7">{{ $slot }}</div>@endif
    </div>
</section>
