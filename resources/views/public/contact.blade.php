@php
    $whatsapp = preg_replace('/\D/', '', (string) setting('whatsapp'));
    $contacts = array_filter([
        ['map-pin', 'Alamat', setting('address'), Route::has('site.location') ? route('site.location') : null, 'Lihat peta & arah'],
        ['phone', 'Telepon', setting('phone'), setting('phone') ? 'tel:'.preg_replace('/[^0-9+]/', '', setting('phone')) : null, 'Telepon sekarang'],
        ['message-circle', 'WhatsApp', setting('whatsapp') ? '+'.$whatsapp : null, $whatsapp ? 'https://wa.me/'.$whatsapp : null, 'Kirim chat'],
        ['mail', 'Email', setting('email'), setting('email') ? 'mailto:'.setting('email') : null, 'Kirim email'],
        ['clock', 'Jam layanan', setting('opening_hours'), null, null],
    ], fn ($contact) => filled($contact[2]));
@endphp
<x-layouts.public title="Hubungi Kami" description="Alamat, telepon, WhatsApp, email, dan jam layanan {{ setting('school_name', 'SPS Nurul Salam') }}, serta formulir pertanyaan.">
    <x-site.page-hero title="Hubungi kami" lead="Kami senang menjawab pertanyaan seputar pendaftaran, kegiatan, maupun kunjungan ke sekolah." :breadcrumbs="['Kontak' => null]" />

    <section class="py-8 sm:py-12 lg:py-14">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-[1fr_1.25fr] lg:px-8">
            <div>
                <x-site.section-title title="Kontak sekolah" />
                <ul class="mt-7 space-y-3">
                    @foreach ($contacts as [$icon, $label, $value, $href, $action])
                        <li>
                            <x-site.card :hover="(bool) $href" class="flex items-start gap-4 p-5">
                                <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-krem text-brand-700 ring-1 ring-krem-tua"><x-icon :name="$icon" class="size-5" /></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold text-slate-500">{{ $label }}</span>
                                    <span class="block font-semibold break-words text-tinta">{{ $value }}</span>
                                    @if ($href)
                                        <a href="{{ $href }}" @if (str_starts_with($href, 'http')) target="_blank" rel="noopener" @endif class="mt-1 inline-flex items-center gap-1 text-sm font-bold text-brand-700 hover:underline">{{ $action }} <x-icon name="chevron-right" class="size-4" /></a>
                                    @endif
                                </span>
                            </x-site.card>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-6 grid gap-3 sm:grid-cols-2">
                    @if (Route::has('site.feedback'))
                        <a href="{{ route('site.feedback') }}" class="flex items-center gap-3 rounded-3xl bg-mentari-soft p-4 font-semibold text-tinta transition hover:brightness-[1.02]">
                            <span class="flex size-10 items-center justify-center rounded-xl bg-white text-amber-700"><x-icon name="lightbulb" class="size-5" /></span> Saran & pengaduan
                        </a>
                    @endif
                    <a href="{{ route('faq') }}" class="flex items-center gap-3 rounded-3xl bg-langit-soft p-4 font-semibold text-tinta transition hover:brightness-[1.02]">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-white text-sky-700"><x-icon name="circle-help" class="size-5" /></span> Pertanyaan umum
                    </a>
                </div>
            </div>

            <div>
                <livewire:site.contact-form />
            </div>
        </div>
    </section>

    @if (setting('maps_embed'))
        <section class="pb-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="relative overflow-hidden rounded-3xl border border-krem-tua">
                    <iframe src="{{ setting('maps_embed') }}" class="h-[22rem] w-full" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta lokasi sekolah"></iframe>
                    @if (Route::has('site.location'))
                        <a href="{{ route('site.location') }}" class="btn-ppdb absolute right-4 bottom-4">Petunjuk arah</a>
                    @endif
                </div>
            </div>
        </section>
    @endif
</x-layouts.public>
