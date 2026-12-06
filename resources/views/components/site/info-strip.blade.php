{{--
    Deret informasi singkat berikon (label kecil + nilai), dalam kartu putih membulat.
    Item tanpa nilai otomatis disembunyikan.

    Pemakaian: <x-site.info-strip :items="[['icon' => 'id-card', 'label' => 'NPSN', 'value' => setting('npsn')], ...]" />
--}}
@props(['items'])
@php $items = array_values(array_filter($items, fn ($item) => filled($item['value'] ?? null))); @endphp
@if ($items)
    <dl {{ $attributes->class(['grid gap-x-6 gap-y-5 rounded-3xl border border-krem-tua bg-white p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-4']) }}>
        @foreach ($items as $item)
            <div class="flex items-center gap-3">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-krem text-brand-700 ring-1 ring-krem-tua" aria-hidden="true">
                    <x-icon :name="$item['icon']" class="size-5" />
                </span>
                <div class="min-w-0">
                    <dt class="text-xs font-semibold text-slate-500">{{ $item['label'] }}</dt>
                    <dd class="font-semibold text-tinta">{{ $item['value'] }}</dd>
                </div>
            </div>
        @endforeach
    </dl>
@endif
