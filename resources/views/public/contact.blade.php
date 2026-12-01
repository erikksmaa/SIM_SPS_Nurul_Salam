<x-layouts.public title="Kontak">
    <x-site.page-hero title="Hubungi kami" lead="Kami senang menjawab pertanyaan seputar pendaftaran, program, maupun kunjungan sekolah." />

    <section class="py-16">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <livewire:site.contact-form />
            </div>
            <div class="space-y-6">
                <ul class="grid gap-4 sm:grid-cols-2">
                    @foreach ([['map-pin', 'Alamat', setting('address')], ['clock', 'Jam layanan', setting('opening_hours')], ['phone', 'Telepon', setting('phone')], ['mail', 'Email', setting('email')]] as [$icon, $label, $value])
                        <li class="rounded-3xl border border-krem-tua bg-krem p-5">
                            <span class="flex size-11 items-center justify-center rounded-xl bg-white text-brand-700 ring-1 ring-krem-tua"><x-icon :name="$icon" class="size-5" /></span>
                            <p class="mt-3 text-sm text-slate-500">{{ $label }}</p>
                            <p class="font-semibold text-tinta">{{ $value }}</p>
                        </li>
                    @endforeach
                </ul>
                @if (setting('maps_embed'))
                    <iframe src="{{ setting('maps_embed') }}" class="aspect-[4/3] w-full rounded-3xl border border-krem-tua" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Lokasi sekolah"></iframe>
                @endif
            </div>
        </div>
    </section>
</x-layouts.public>
