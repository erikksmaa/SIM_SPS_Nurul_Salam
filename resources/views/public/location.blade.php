<x-layouts.public title="Lokasi" description="Lokasi dan petunjuk arah menuju {{ setting('school_name', 'SPS Nurul Salam') }}: {{ setting('address') }}">
    <x-site.page-hero title="Lokasi sekolah" :lead="setting('address')" :breadcrumbs="['Kontak' => route('contact')]" current="Lokasi">
        <div class="flex flex-wrap gap-3">
            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="btn-ppdb"><x-icon name="map" class="size-4" /> Buka di Google Maps</a>
            <a href="{{ $directionsUrl }}" target="_blank" rel="noopener" class="btn-outline-pill"><x-icon name="navigation" class="size-4" /> Rute dari lokasi saya</a>
        </div>
    </x-site.page-hero>

    <section class="py-8 sm:py-12 lg:py-14">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-[1.7fr_1fr] lg:px-8">
            <div class="overflow-hidden rounded-3xl border border-krem-tua bg-krem">
                @if (setting('maps_embed'))
                    <iframe src="{{ setting('maps_embed') }}" class="h-[26rem] w-full lg:h-[34rem]" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta lokasi sekolah"></iframe>
                @else
                    <x-site.illustration icon="map-pin" tone="krem" label="Peta belum diatur" class="h-[26rem] w-full lg:h-[34rem]" />
                @endif
            </div>

            <div class="space-y-6">
                <x-site.card :hover="false" class="p-6 sm:p-7">
                    <h2 class="font-display text-xl font-bold text-tinta">Alamat</h2>
                    <p class="mt-2 text-slate-700">{{ setting('address') }}</p>
                    @if (setting('opening_hours'))
                        <p class="mt-4 flex items-center gap-2 text-slate-600"><x-icon name="clock" class="size-4 text-brand-600" /> {{ setting('opening_hours') }}</p>
                    @endif
                </x-site.card>

                <x-site.card :hover="false" class="bg-krem p-6 sm:p-7">
                    <h2 class="font-display text-xl font-bold text-tinta">Petunjuk arah</h2>
                    @if ($directions)
                        <ol class="mt-5 space-y-4">
                            @foreach ($directions as $step)
                                <li class="flex gap-4">
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-mentari font-display font-bold text-tinta">{{ $loop->iteration }}</span>
                                    <span class="pt-0.5 text-slate-700">{{ $step }}</span>
                                </li>
                            @endforeach
                        </ol>
                    @else
                        <p class="mt-2 text-slate-600">Gunakan tombol “Rute dari lokasi saya” untuk panduan langsung dari Google Maps.</p>
                    @endif
                </x-site.card>

                <p class="text-slate-600">Kesulitan menemukan sekolah? <a href="{{ route('contact') }}" class="font-semibold text-brand-700 underline underline-offset-4">Hubungi kami</a>.</p>
            </div>
        </div>
    </section>
</x-layouts.public>
