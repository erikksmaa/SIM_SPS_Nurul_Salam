{{--
    Hero halaman bergaya kertas buku tulis: garis horizontal, garis margin merah, breadcrumb,
    judul dengan coretan kuning di bawah kata pertama, pengantar, dan slot opsional (cari/tab/filter).
    Ornamen asli SPS Nurul Salam (blob, orbit putus-putus, pelangi) tetap di ruang kanan.

    current: teks breadcrumb terakhir bila berbeda dari judul (mis. nama tab).
    Pemakaian: <x-site.page-hero title="Berita & artikel" lead="..." :breadcrumbs="['Informasi' => null]">...</x-site.page-hero>
--}}
@props(['title', 'lead' => null, 'breadcrumbs' => [], 'current' => null])
@php
    [$firstWord, $restOfTitle] = array_pad(preg_split('/\s+/u', trim($title), 2), 2, '');
@endphp
<section {{ $attributes->merge(['class' => 'relative overflow-hidden border-b border-garis bg-buku-tulis']) }}>
    <span class="pointer-events-none absolute inset-y-0 left-3 w-0.5 bg-margin sm:left-5 lg:left-8" aria-hidden="true"></span>

    <div class="pointer-events-none absolute inset-y-0 right-0 hidden w-1/2 md:block" aria-hidden="true">
        <svg class="absolute -top-20 -right-16 w-[24rem] text-mentari-soft" viewBox="-100 -100 200 200">
            <path fill="currentColor" d="M44.7,-62.2C57.3,-52.6,66.4,-39.1,71.3,-23.9C76.2,-8.7,76.9,8.2,70.9,22.1C64.9,36,52.2,46.9,38.3,55.8C24.4,64.7,9.3,71.6,-6.6,72.9C-22.5,74.2,-39.2,69.9,-51.5,59.9C-63.8,49.9,-71.7,34.2,-74.8,17.6C-77.9,1,-76.2,-16.5,-68.5,-30.3C-60.8,-44.1,-47.1,-54.2,-32.8,-63C-18.5,-71.8,-3.6,-79.3,10.4,-77.3C24.4,-75.3,32.1,-71.8,44.7,-62.2Z"/>
        </svg>
        <svg class="absolute bottom-6 left-[22%] size-32 text-brand-200" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-dasharray="5 7">
            <circle cx="60" cy="60" r="22" stroke-width="1.5"/>
            <circle cx="60" cy="60" r="40" stroke-width="1.25"/>
            <circle cx="60" cy="60" r="58" stroke-width="1"/>
        </svg>
        <svg class="absolute right-[12%] bottom-8 w-28" viewBox="0 0 120 64" fill="none" stroke-width="8" stroke-linecap="round">
            <path d="M12 60a48 48 0 0 1 96 0" stroke="#f6b7c8"/>
            <path d="M24 60a36 36 0 0 1 72 0" stroke="#fbdd8f"/>
            <path d="M36 60a24 24 0 0 1 48 0" stroke="#b5d8f1"/>
        </svg>
    </div>

    <div class="relative mx-auto max-w-7xl px-4 pt-10 pb-12 pl-8 sm:px-6 sm:pl-12 lg:px-8 lg:pt-14 lg:pb-16 lg:pl-16">
        <nav aria-label="Breadcrumb">
            <ol class="flex flex-wrap items-center gap-1.5 text-sm text-slate-600">
                <li><a href="{{ route('home') }}" class="hover:text-brand-700 hover:underline">Beranda</a></li>
                @foreach ($breadcrumbs as $label => $url)
                    <li class="flex items-center gap-1.5">
                        <x-icon name="chevron-right" class="size-3.5 text-slate-400" />
                        @if ($url)<a href="{{ $url }}" class="hover:text-brand-700 hover:underline">{{ $label }}</a>@else<span>{{ $label }}</span>@endif
                    </li>
                @endforeach
                <li class="flex items-center gap-1.5">
                    <x-icon name="chevron-right" class="size-3.5 text-slate-400" />
                    <span class="font-semibold text-tinta" aria-current="page">{{ $current ?? $title }}</span>
                </li>
            </ol>
        </nav>

        <h1 class="mt-5 max-w-4xl font-display text-[2.125rem] leading-[1.15] font-bold text-brand-900 sm:text-5xl lg:text-[3.5rem]">
            <span class="relative inline-block">{{ $firstWord }}<svg class="absolute -bottom-2.5 left-0 h-3 w-[110px] max-w-full" viewBox="0 0 110 12" preserveAspectRatio="none" fill="none" aria-hidden="true"><path d="M3 8c16-5 30-6 44-3s30 5 60-2" stroke="#F5B52E" stroke-width="4.5" stroke-linecap="round"/></svg></span>
            {{ $restOfTitle }}
        </h1>

        @if ($lead)<p class="mt-6 max-w-2xl text-lg text-slate-600">{{ $lead }}</p>@endif

        @if ($slot->isNotEmpty())<div class="mt-7">{{ $slot }}</div>@endif
    </div>
</section>
