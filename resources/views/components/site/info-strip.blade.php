{{--
    Deret informasi singkat berikon (label kecil + nilai), dalam kartu putih membulat.
    Item tanpa nilai otomatis disembunyikan.

    Pemakaian: <x-site.info-strip :items="[['icon' => 'id-card', 'label' => 'NPSN', 'value' => setting('npsn')], ...]" />
--}}
@props(['items'])
@php $items = array_values(array_filter($items, fn ($item) => filled($item['value'] ?? null))); @endphp
@if ($items)
    <dl {{ $attributes->class(['grid grid-cols-2 gap-x-3 gap-y-4 rounded-[1.25rem] border border-krem-tua bg-white p-4 sm:gap-x-6 sm:gap-y-5 sm:rounded-3xl sm:p-6 lg:grid-cols-4']) }}>
        @foreach ($items as $item)
            <div class="flex min-w-0 items-center gap-2.5 sm:gap-3">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-krem sm:size-11 text-brand-700 ring-1 ring-krem-tua" aria-hidden="true">
                    <x-icon :name="$item['icon']" class="size-4 sm:size-5" />
                </span>
                <div class="min-w-0">
                    <dt class="text-[11px] font-semibold text-slate-500 sm:text-xs">{{ $item['label'] }}</dt>
                    <dd class="text-sm leading-snug font-semibold text-tinta sm:text-base">{{ $item['value'] }}</dd>
                </div>
            </div>
        @endforeach
    </dl>
@endif
