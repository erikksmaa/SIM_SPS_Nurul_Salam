@php $tones = ['kuning', 'biru', 'hijau', 'jambu', 'krem']; @endphp
@if ($facilities->isEmpty())
    <x-site.empty icon="building-2" title="Data fasilitas belum tersedia" text="Sarana dan fasilitas sekolah akan tampil di sini." />
@else
    <div class="space-y-16">
        @foreach (\App\Models\Facility::GROUPS as $group => [$label, $icon])
            @continue(! $facilities->has($group))
            <section>
                <x-site.section-title :title="$label" />
                <div class="mt-5 grid grid-cols-2 gap-3 sm:gap-5 sm:mt-6 lg:grid-cols-3">
                    @foreach ($facilities[$group] as $facility)
                        <x-site.card class="flex flex-col overflow-hidden">
                            @if ($facility->photo)
                                <img src="{{ $facility->photo_thumb_url }}" alt="{{ $facility->name }}" class="aspect-[16/10] w-full object-cover" loading="lazy">
                            @else
                                <x-site.illustration :icon="$icon" :tone="$tones[$loop->index % count($tones)]" class="aspect-[16/10] w-full" />
                            @endif
                            <div class="flex flex-1 flex-col p-3 sm:p-5">
                                <div class="flex items-start justify-between gap-3">
                                    <h3 class="font-display text-[0.9375rem] leading-snug font-bold text-tinta sm:text-xl">{{ $facility->name }}</h3>
                                    <x-site.badge color="abu" class="shrink-0">{{ $facility->units }} unit</x-site.badge>
                                </div>
                                @if ($facility->description)<p class="mt-2 flex-1 text-slate-600">{{ $facility->description }}</p>@endif
                                <p class="mt-4 text-sm text-slate-500">Kondisi: <span class="font-semibold text-tinta">{{ $facility->condition_label }}</span></p>
                            </div>
                        </x-site.card>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
@endif
