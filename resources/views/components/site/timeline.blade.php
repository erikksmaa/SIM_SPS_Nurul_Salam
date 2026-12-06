{{--
    Linimasa vertikal (titik + garis kuning), untuk prestasi.

    Pemakaian:
    <x-site.timeline :items="[
        ['image' => $url, 'icon' => 'trophy', 'eyebrow' => '2026 · Tingkat Kabupaten', 'title' => 'Juara 1 Lomba Mewarnai', 'subtitle' => 'Nama peraih', 'text' => 'Deskripsi', 'href' => null],
    ]" />
--}}
@props(['items'])
<ol {{ $attributes->class(['relative space-y-8 pl-10 sm:pl-12']) }}>
    <span class="absolute top-3 bottom-3 left-[11px] w-0.5 rounded-full bg-mentari/70 sm:left-[13px]" aria-hidden="true"></span>
    @foreach ($items as $item)
        <li class="relative">
            <span class="absolute top-3 -left-10 flex size-6 items-center justify-center rounded-full bg-mentari ring-4 ring-white sm:-left-12 sm:size-7" aria-hidden="true"></span>
            <div class="grid gap-5 sm:grid-cols-[13rem_1fr] sm:items-start">
                @if ($item['image'] ?? null)
                    <img src="{{ $item['image'] }}" alt="" class="aspect-[4/3] w-full rounded-3xl object-cover ring-1 ring-krem-tua" loading="lazy">
                @else
                    <x-site.illustration :icon="$item['icon'] ?? 'trophy'" :tone="$item['tone'] ?? 'kuning'" class="aspect-[4/3] w-full rounded-3xl ring-1 ring-krem-tua" />
                @endif
                <div>
                    @if ($item['eyebrow'] ?? null)<p class="text-sm font-semibold text-jambu">{{ $item['eyebrow'] }}</p>@endif
                    <h3 class="mt-1 font-display text-xl font-bold text-tinta sm:text-[1.375rem]">
                        @if ($item['href'] ?? null)<a href="{{ $item['href'] }}" class="hover:text-brand-700">{{ $item['title'] }}</a>@else{{ $item['title'] }}@endif
                    </h3>
                    @if ($item['subtitle'] ?? null)<p class="mt-1 font-semibold text-slate-600">{{ $item['subtitle'] }}</p>@endif
                    @if ($item['text'] ?? null)<p class="mt-2 text-slate-600">{{ $item['text'] }}</p>@endif
                </div>
            </div>
        </li>
    @endforeach
</ol>
