{{-- Footer publik (tema Cokelat hangat): latar kakao, teks latte, judul kolom madu, 4 kolom. Tautan dari App\Support\SiteMenu::footer(). --}}
@php
    $links = \App\Support\SiteMenu::footer();
    $whatsapp = (string) setting('whatsapp');
    $whatsappDisplay = str_starts_with($whatsapp, '62') ? '0'.substr($whatsapp, 2) : $whatsapp;
    $socials = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube', 'tiktok' => 'TikTok'];
@endphp
<footer class="relative mt-auto text-latte">
    <div class="bg-kakao">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 pt-16 pb-14 sm:px-6 md:grid-cols-2 lg:grid-cols-[1.3fr_1fr_1fr_1.2fr] lg:px-8">
            <div>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                    <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-krim p-1.5"><x-logo class="size-full" /></span>
                    <span class="font-display text-2xl font-extrabold text-krim">{{ setting('school_name', 'SPS Nurul Salam') }}</span>
                </a>
                <p class="mt-5 text-sm leading-relaxed text-latte">{{ setting('hero_title') }}</p>
                <p class="mt-1 text-sm text-latte/80">
                    @if (setting('accreditation'))Terakreditasi {{ setting('accreditation') }} · @endif NPSN {{ setting('npsn') }}
                </p>
                <div class="mt-6 flex flex-wrap gap-2.5">
                    @foreach ($socials as $key => $label)
                        @if (setting($key))
                            <a href="{{ setting($key) }}" target="_blank" rel="noopener" class="flex size-10 items-center justify-center rounded-full bg-kakao-garis text-krim transition hover:bg-madu hover:text-kakao" aria-label="{{ $label }} {{ setting('school_name') }}">
                                <x-icon :name="$key" class="size-4" />
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>

            <div>
                <p class="text-sm font-extrabold tracking-[0.08em] text-madu uppercase">Jelajahi</p>
                <ul class="mt-4 space-y-2.5 text-sm">
                    @foreach ($links['jelajahi'] as $link)
                        <li><a href="{{ $link['url'] }}" class="text-latte transition hover:text-madu">{{ $link['label'] }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <p class="text-sm font-extrabold tracking-[0.08em] text-madu uppercase">Layanan</p>
                <ul class="mt-4 space-y-2.5 text-sm">
                    @foreach ($links['layanan'] as $link)
                        <li><a href="{{ $link['url'] }}" class="text-latte transition hover:text-madu">{{ $link['label'] }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <p class="text-sm font-extrabold tracking-[0.08em] text-madu uppercase">Hubungi kami</p>
                <ul class="mt-4 space-y-3.5 text-sm">
                    @if (setting('address'))<li class="flex gap-2.5"><x-icon name="map-pin" class="mt-0.5 size-4 text-madu" /> <span>{{ setting('address') }}</span></li>@endif
                    @if ($whatsapp)
                        <li class="flex gap-2.5"><x-icon name="message-circle" class="mt-0.5 size-4 text-madu" /> <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" class="hover:text-madu">{{ $whatsappDisplay }}</a></li>
                    @elseif (setting('phone'))
                        <li class="flex gap-2.5"><x-icon name="phone" class="mt-0.5 size-4 text-madu" /> <span>{{ setting('phone') }}</span></li>
                    @endif
                    @if (setting('email'))<li class="flex gap-2.5"><x-icon name="mail" class="mt-0.5 size-4 text-madu" /> <a href="mailto:{{ setting('email') }}" class="break-all hover:text-madu">{{ setting('email') }}</a></li>@endif
                </ul>
            </div>
        </div>
        <div class="border-t border-kakao-garis">
            <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-5 text-xs text-latte/80 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <p>&copy; {{ date('Y') }} {{ setting('school_full_name', setting('school_name')) }}. Hak cipta dilindungi.</p>
                <p>Sistem Informasi Manajemen PAUD</p>
            </div>
        </div>
    </div>
</footer>
