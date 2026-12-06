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
        <span class="absolute -top-24 -right-20 size-80 rounded-full bg-cokelat/60"></span>
        <span class="absolute right-40 -bottom-16 size-40 rounded-full border-[14px] border-kakao-garis"></span>
        <span class="absolute top-10 right-1/3 hidden size-3 rounded-full bg-madu md:block"></span>
    </div>

    <div class="relative mx-auto max-w-7xl px-4 pt-10 pb-14 sm:px-6 lg:px-8 lg:pt-12 lg:pb-20">
        <nav aria-label="Breadcrumb">
            <ol class="flex flex-wrap items-center gap-1.5 text-sm font-semibold text-latte">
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

        <p class="mt-8 text-sm font-extrabold tracking-[0.08em] text-madu uppercase">{{ $eyebrow }}</p>
        <h1 class="mt-3 max-w-4xl text-[2.5rem] text-krim sm:text-5xl lg:text-[3.5rem]">
            {{ implode(' ', $words) }}@if ($lastWord) <span class="text-madu">{{ $lastWord }}</span>@endif
        </h1>

        @if ($lead)<p class="mt-5 max-w-2xl text-lg text-latte">{{ $lead }}</p>@endif

        @if ($slot->isNotEmpty())<div class="mt-8">{{ $slot }}</div>@endif
    </div>
</section>
