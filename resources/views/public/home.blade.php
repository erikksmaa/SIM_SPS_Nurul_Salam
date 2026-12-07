@php
    $grade = setting('accreditation_grade');
    $accreditation = $grade ? 'Terakreditasi '.$grade.(setting('accreditation_predicate') ? ' ('.setting('accreditation_predicate').')' : '') : setting('level');
    $whatsapp = preg_replace('/\D/', '', (string) setting('whatsapp'));
@endphp
<x-layouts.public :description="setting('hero_subtitle')">
    @push('head')
        <script type="application/ld+json">{!! json_encode(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Preschool',
            'name' => setting('school_full_name', setting('school_name')),
            'url' => route('home'),
            'logo' => setting('logo') ? \Illuminate\Support\Facades\Storage::url(setting('logo')) : asset('favicon.svg'),
            'telephone' => setting('phone'),
            'email' => setting('email'),
            'address' => setting('address') ? ['@type' => 'PostalAddress', 'streetAddress' => setting('address'), 'addressCountry' => 'ID'] : null,
            'foundingDate' => setting('founded_year'),
            'sameAs' => array_values(array_filter([setting('instagram'), setting('facebook'), setting('youtube'), setting('tiktok')])),
        ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endpush

    {{-- 1. HERO kakao: chip akreditasi, judul (kata terakhir madu) + slider, tombol, kolase foto --}}
    @php
        $heroPhotos = array_slice($activityPhotos, 0, 2);
        $ratio = $stats['teachers'] > 0 ? '1 : '.max(1, (int) round($stats['students'] / $stats['teachers'])) : null;
    @endphp
    <section class="relative overflow-hidden bg-kakao text-krim">
        <div class="pointer-events-none absolute inset-0" aria-hidden="true">
            <span class="absolute -top-32 -left-24 size-96 rounded-full bg-cokelat/35"></span>
            <span class="absolute right-[8%] bottom-24 hidden size-4 rounded-full bg-madu md:block"></span>
        </div>
        <div class="relative mx-auto grid max-w-7xl items-center gap-10 px-4 pt-7 pb-20 sm:px-6 sm:pt-10 sm:pb-24 md:grid-cols-[1.15fr_1fr] lg:gap-14 lg:px-8 lg:pt-14 lg:pb-32">
            <div x-data="{ active: 0, count: {{ count($slides) }}, timer: null,
                    start() { if (this.count < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return; this.timer = setInterval(() => this.active = (this.active + 1) % this.count, 6500) },
                    stop() { clearInterval(this.timer) } }"
                 x-init="start()" x-on:mouseenter="stop()" x-on:mouseleave="start()" x-on:focusin="stop()">
                <div class="flex flex-wrap gap-1.5 text-xs font-extrabold sm:gap-2 sm:text-sm">
                    @if ($accreditation)<span class="rounded-full bg-kakao-garis px-3 py-1 sm:px-4 sm:py-1.5 text-madu">{{ $accreditation }}</span>@endif
                    @if (setting('npsn'))<span class="rounded-full bg-kakao-garis px-3 py-1 sm:px-4 sm:py-1.5 text-pasir">NPSN {{ setting('npsn') }}</span>@endif
                    <span class="hidden rounded-full bg-kakao-garis px-3 py-1 text-pasir sm:inline sm:px-4 sm:py-1.5">Sidodadi, Kedungwuni</span>
                </div>

                <div class="relative mt-4 grid sm:mt-6">
                    @foreach ($slides as $index => $slide)
                        @php
                            $titleWords = preg_split('/\s+/u', trim($slide['title']));
                            $titleLast = count($titleWords) > 1 ? array_pop($titleWords) : null;
                        @endphp
                        <div class="col-start-1 row-start-1 transition duration-500" x-bind:class="active === {{ $index }} ? 'opacity-100' : 'pointer-events-none opacity-0'" @if ($index > 0) x-cloak @endif x-bind:aria-hidden="(active !== {{ $index }}).toString()">
                            <{{ $index === 0 ? 'h1' : 'p' }} class="font-display text-[2.5rem] leading-[1.03] font-extrabold tracking-[-0.02em] sm:text-[3.25rem] lg:text-[4.5rem]">{{ implode(' ', $titleWords) }}@if ($titleLast) <span class="text-madu">{{ $titleLast }}</span>@endif</{{ $index === 0 ? 'h1' : 'p' }}>
                            @if ($slide['subtitle'])<p class="mt-3 max-w-xl text-base leading-relaxed text-latte sm:mt-5 sm:text-lg lg:text-xl">{{ $slide['subtitle'] }}</p>@endif
                        </div>
                    @endforeach
                </div>

                <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-3 sm:mt-8">
                    <a href="{{ route('ppdb.info') }}" class="btn-ppdb px-6 py-3 text-sm sm:px-8 sm:py-4 sm:text-base">Daftar PPDB{{ $period ? ' '.\Illuminate\Support\Str::before($period->academic_year, '/') : '' }} <x-icon name="arrow-right" class="size-4" /></a>
                    <a href="{{ route('profile.history') }}" class="text-sm font-extrabold text-krim underline decoration-karamel decoration-[3px] underline-offset-8 transition hover:text-madu sm:text-base">Kenali sekolah kami</a>
                </div>

                @if (count($slides) > 1)
                    <div class="mt-6 flex items-center gap-2 sm:mt-8" role="group" aria-label="Pilih slide">
                        @foreach ($slides as $index => $slide)
                            <button type="button" x-on:click="active = {{ $index }}" class="h-2.5 rounded-full transition-all" x-bind:class="active === {{ $index }} ? 'w-8 bg-madu' : 'w-2.5 bg-kakao-garis hover:bg-latte/60'" aria-label="Slide {{ $index + 1 }}" x-bind:aria-current="active === {{ $index }} ? 'true' : 'false'"></button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Kolase foto kegiatan: foto besar berbingkai cokelat, foto kecil berbingkai krim, kartu rasio guru:anak --}}
            <div class="relative mx-auto hidden w-full max-w-xl pb-10 md:block lg:pb-0" aria-hidden="true">
                <div class="overflow-hidden rounded-[2.25rem] border-[6px] border-cokelat bg-cokelat">
                    @if ($heroPhotos)
                        <img src="{{ $heroPhotos[0]['src'] }}" alt="" class="aspect-[5/4] w-full object-cover">
                    @else
                        <x-site.illustration icon="school" tone="coklat" class="aspect-[5/4] w-full" />
                    @endif
                </div>
                <div class="absolute -bottom-2 -left-4 w-[44%] overflow-hidden rounded-[1.75rem] border-[6px] border-krim bg-krim shadow-2xl sm:-left-10 lg:-bottom-14">
                    @if (count($heroPhotos) > 1)
                        <img src="{{ $heroPhotos[1]['thumb'] }}" alt="" class="aspect-square w-full object-cover">
                    @else
                        <x-site.illustration icon="smile" tone="kuning" class="aspect-square w-full" />
                    @endif
                </div>
                @if ($ratio)
                    <div class="absolute -top-5 -right-2 rounded-3xl bg-krim px-5 py-4 text-kakao shadow-2xl sm:-right-6">
                        <p class="font-display text-3xl leading-none font-extrabold text-cokelat">{{ $ratio }}</p>
                        <p class="mt-1 text-sm font-bold text-redup">rasio guru : anak</p>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- 1b. KARTU ANGKA: menumpuk ke bawah hero --}}
    <div class="relative z-10 mx-auto -mt-14 max-w-6xl px-4 sm:-mt-16 sm:px-6 lg:-mt-20 lg:px-8">
        <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-[1.5rem] border border-pasir bg-pasir shadow-[0_30px_60px_-20px_rgba(46,29,18,0.35)] sm:grid-cols-4 sm:rounded-[1.75rem]">
            @foreach (array_filter([
                [$stats['students'], 'Anak aktif'],
                [$stats['teachers'], 'Guru'],
                [$stats['groups'], 'Rombongan belajar'],
                $stats['alumni'] > 0 ? [$stats['alumni'].'+', 'Alumni'] : [setting('founded_year') ?: '—', 'Berdiri sejak'],
            ]) as [$value, $label])
                <div class="bg-white px-3 py-4 text-center sm:px-6 sm:py-7">
                    <dt class="sr-only">{{ $label }}</dt>
                    <dd class="font-display text-[2rem] leading-none font-extrabold text-cokelat sm:text-[2.5rem] lg:text-[3rem]">{{ $value }}</dd>
                    <dd class="mt-1 text-xs font-bold text-redup sm:mt-2 sm:text-sm" aria-hidden="true">{{ $label }}</dd>
                </div>
            @endforeach
        </dl>
    </div>

    {{-- 2. SAMBUTAN KEPALA SEKOLAH --}}
    @if ($headmaster && filled($headmaster['message']))
        <section class="py-8 sm:py-12 lg:py-20">
            <div class="mx-auto grid max-w-7xl items-center gap-6 px-4 sm:grid-cols-[13rem_1fr] sm:gap-10 sm:px-6 lg:grid-cols-[18rem_1fr] lg:gap-16 lg:px-8">
                <x-site.polaroid :src="$headmaster['photo']" :alt="$headmaster['name']" :caption="$headmaster['name']" :sub="$headmaster['role']" icon="user-round" tone="hijau" class="mx-auto w-full max-w-[9rem] sm:max-w-none" />
                <div>
                    <x-site.section-title eyebrow="Sambutan" title="Sambutan kepala sekolah" />
                    <div class="mt-4 space-y-3 leading-relaxed text-redup sm:mt-5 lg:text-lg">
                        @foreach (preg_split('/\R{2,}|\R/u', trim($headmaster['message'])) as $paragraph)
                            @if (filled($paragraph))<p>{{ $paragraph }}</p>@endif
                        @endforeach
                    </div>
                    <a href="{{ route('profile.history') }}" class="group mt-5 inline-flex items-center gap-1 text-sm font-extrabold text-cokelat hover:text-kakao sm:text-base">Baca sejarah dan profil sekolah <x-icon name="chevron-right" class="size-4 transition-transform motion-safe:group-hover:translate-x-0.5" /></a>
                </div>
            </div>
        </section>
    @endif

    {{-- 2b. GURU & STAF --}}
    @if ($staff)
        <section class="py-8 sm:py-12 lg:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-site.section-title eyebrow="Guru & staf" title="Didampingi guru yang hangat" lead="Wajah-wajah yang menemani Ananda belajar dan bermain setiap hari." :href="route('teachers')" link="Lihat semua" />
                <div class="mt-6 grid grid-cols-2 gap-3 sm:mt-8 sm:gap-5 md:grid-cols-4 lg:mt-10">
                    @foreach ($staff as $person)
                        <article class="overflow-hidden rounded-[1.25rem] bg-krim sm:rounded-[1.75rem]">
                            <div class="relative aspect-square bg-pasir sm:aspect-[4/5]">
                                @if ($person['photo'])
                                    <img src="{{ $person['photo'] }}" alt="Foto {{ $person['name'] }}" class="size-full object-cover" loading="lazy">
                                @else
                                    <div class="flex size-full items-center justify-center text-latte"><x-icon name="user-round" class="size-12 sm:size-20" /></div>
                                @endif
                                <span class="absolute bottom-2 left-2 max-w-[calc(100%-1rem)] truncate rounded-full bg-kakao px-2.5 py-1 text-[10px] font-extrabold text-madu sm:bottom-3 sm:left-3 sm:px-3 sm:text-xs">{{ $person['role'] }}</span>
                            </div>
                            <div class="p-3 sm:p-5">
                                <h3 class="text-[0.9375rem] leading-snug font-extrabold text-kakao sm:text-lg">{{ $person['name'] }}</h3>
                                @if ($person['note'])<p class="mt-1 line-clamp-2 text-xs text-redup sm:text-sm">{{ $person['note'] }}</p>@endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 3. KELAS SESUAI TAHAP USIA — pita pasir --}}
    @if ($groups->isNotEmpty())
        @php
            $classTones = [
                ['bg-white text-kakao', 'text-cokelat', 'text-redup', 'bg-pasir', 'bg-karamel', 'text-cokelat'],
                ['bg-cokelat text-krim', 'text-madu', 'text-latte', 'bg-kakao-garis', 'bg-madu', 'text-madu'],
                ['bg-kakao text-krim', 'text-madu', 'text-latte', 'bg-kakao-garis', 'bg-madu', 'text-madu'],
            ];
        @endphp
        <section class="bg-pasir py-8 sm:py-12 lg:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-site.section-title eyebrow="Kelas" title="Kelas sesuai tahap usia" lead="Setiap jenjang didampingi guru kelas dengan jumlah anak per kelas yang terbatas." :href="route('site.learning')" link="Lihat pembelajaran" />
                <div @class(['mt-6 grid grid-cols-2 gap-3 sm:mt-8 sm:gap-5 lg:mt-10', '[&>*:last-child:nth-child(odd)]:col-span-2 md:grid-cols-3 md:[&>*:last-child:nth-child(odd)]:col-span-1' => $groups->count() >= 3])>
                    @foreach ($groups as $group)
                        @php
                            [$card, $big, $muted, $track, $bar, $link] = $classTones[$loop->index % 3];
                            $filled = $group->capacity > 0 ? min(100, (int) round($group->students_count / $group->capacity * 100)) : 0;
                        @endphp
                        <article class="flex flex-col rounded-[1.25rem] p-4 sm:rounded-[1.75rem] sm:p-6 lg:p-7 {{ $card }}">
                            <p class="text-[10px] font-extrabold tracking-[0.08em] uppercase sm:text-xs {{ $muted }}">Kelas {{ $group->name }}</p>
                            <p class="mt-2 font-display text-[2rem] leading-none font-extrabold tracking-[-0.02em] sm:mt-3 sm:text-[3rem] lg:text-[3.75rem] {{ $big }}">{{ $group->age_range }}</p>
                            <p class="mt-3 line-clamp-2 text-xs sm:mt-4 sm:line-clamp-3 sm:text-[0.9375rem] {{ $muted }}">{{ $group->public_description ?: 'Kelas untuk anak usia '.$group->age_range.' dengan pembelajaran melalui bermain.' }}</p>
                            <div class="mt-auto pt-4 sm:pt-6">
                                <div class="flex justify-between text-xs font-bold sm:text-sm"><span>Kursi terisi</span><span>{{ $group->students_count }} / {{ $group->capacity }}</span></div>
                                <div class="mt-2 h-2.5 overflow-hidden rounded-full {{ $track }}" role="progressbar" aria-valuenow="{{ $filled }}" aria-valuemin="0" aria-valuemax="100" aria-label="Kursi terisi kelas {{ $group->name }}">
                                    <div class="h-full rounded-full {{ $bar }}" style="width: {{ $filled }}%"></div>
                                </div>
                            </div>
                            <a href="{{ route('site.learning.show', $group) }}" class="group mt-4 inline-flex items-center gap-1.5 text-xs font-extrabold sm:mt-6 sm:text-sm {{ $link }} hover:underline">Lihat pembelajaran <x-icon name="arrow-right" class="size-4 transition-transform motion-safe:group-hover:translate-x-0.5" /></a>
                        </article>
                    @endforeach
                </div>
                <x-site.info-strip class="mt-4 sm:mt-6" :items="[
                    ['icon' => 'id-card', 'label' => 'NPSN', 'value' => setting('npsn')],
                    ['icon' => 'medal', 'label' => 'Akreditasi', 'value' => $grade ? trim($grade.' '.(setting('accreditation_predicate') ? '('.setting('accreditation_predicate').')' : '')) : null],
                    ['icon' => 'book-open', 'label' => 'Kurikulum', 'value' => setting('curriculum')],
                    ['icon' => 'building-2', 'label' => 'Berdiri sejak', 'value' => setting('founded_year')],
                ]" />
            </div>
        </section>
    @endif

    {{-- 4. PROGRAM UNGGULAN: kolom pengantar + kisi kartu krim bernomor --}}
    @if ($programs)
        <section class="py-8 sm:py-12 lg:py-20">
            <div class="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-[1fr_1.7fr] lg:gap-12 lg:px-8">
                <div class="lg:sticky lg:top-28 lg:self-start">
                    <p class="eyebrow">Program unggulan</p>
                    <h2 class="mt-2 text-[1.75rem] text-kakao sm:mt-3 sm:text-[2.25rem] lg:text-[2.75rem]">Belajar lewat bermain, setiap hari</h2>
                    <p class="mt-2 text-redup sm:mt-3 lg:text-lg">Yang membuat hari-hari anak di sekolah kami berbeda.</p>
                    <a href="{{ route('site.activities') }}" class="group mt-4 inline-flex items-center gap-1.5 text-sm font-extrabold text-cokelat hover:text-kakao sm:mt-6 sm:text-base">Kegiatan anak <x-icon name="arrow-right" class="size-4 transition-transform motion-safe:group-hover:translate-x-0.5" /></a>
                </div>
                <div class="grid grid-cols-2 gap-3 sm:gap-5">
                    @foreach ($programs as $program)
                        <div class="rounded-[1.25rem] bg-krim p-4 sm:rounded-[1.75rem] sm:p-6">
                            <span class="flex size-9 items-center justify-center rounded-xl bg-kakao font-display text-sm font-extrabold text-madu sm:size-11 sm:rounded-2xl sm:text-base">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <h3 class="mt-3 text-[0.9375rem] leading-snug font-extrabold text-kakao sm:mt-4 sm:text-lg">{{ $program['name'] }}</h3>
                            @if ($program['description'])<p class="mt-1 line-clamp-3 text-xs text-redup sm:mt-2 sm:text-[0.9375rem]">{{ $program['description'] }}</p>@endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 4b. KEGIATAN SEKOLAH: mosaik foto (1 ubin besar + ubin kecil + ubin madu) --}}
    @if ($activityPhotos || $video)
        <section class="py-8 sm:py-12 lg:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-site.section-title eyebrow="Kegiatan sekolah" title="Cerita dari kelas" lead="Dokumentasi kegiatan terbaru anak-anak." :href="route('gallery')" link="Buka galeri" />
                <div class="mt-6 grid auto-rows-[8.5rem] grid-cols-2 gap-3 sm:mt-8 sm:auto-rows-[11rem] sm:gap-4 md:grid-cols-4 lg:mt-10 lg:auto-rows-[13rem]">
                    @foreach ($activityPhotos as $photo)
                        @if ($loop->first)
                            <a href="{{ route('gallery') }}" class="group relative col-span-2 row-span-2 overflow-hidden rounded-[1.25rem] bg-pasir sm:rounded-[1.75rem]">
                                <img src="{{ $photo['src'] }}" alt="{{ $photo['title'] }}" class="size-full object-cover transition duration-500 motion-safe:group-hover:scale-105" loading="lazy">
                                <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-kakao/90 via-kakao/40 to-transparent p-4 pt-14 sm:p-6 sm:pt-20">
                                    <span class="block text-[10px] font-extrabold tracking-[0.08em] text-madu uppercase sm:text-sm">{{ $photo['album'] }}</span>
                                    <span class="mt-1 block font-display text-lg leading-tight font-extrabold text-krim sm:text-2xl">{{ $photo['title'] }}</span>
                                </span>
                            </a>
                        @else
                            <a href="{{ route('gallery') }}" class="group relative overflow-hidden rounded-[1.25rem] bg-pasir sm:rounded-[1.75rem]">
                                <img src="{{ $photo['thumb'] }}" alt="{{ $photo['title'] }}" class="size-full object-cover transition duration-500 motion-safe:group-hover:scale-105" loading="lazy">
                                <span class="absolute bottom-2 left-2 max-w-[85%] truncate rounded-full bg-krim px-2.5 py-0.5 text-[10px] font-extrabold text-kakao sm:bottom-3 sm:left-3 sm:px-3 sm:py-1 sm:text-xs">{{ $photo['album'] }}</span>
                            </a>
                        @endif
                        @if ($loop->iteration === 3)
                            <a href="{{ route('gallery') }}" class="flex flex-col justify-between rounded-[1.25rem] bg-madu p-4 text-kakao transition hover:bg-[#f5c25c] sm:rounded-[1.75rem] sm:p-6">
                                <x-icon name="images" class="size-6 sm:size-8" />
                                <span class="font-display text-base leading-tight font-extrabold sm:text-lg lg:text-2xl">Lihat semua foto kegiatan <span aria-hidden="true">→</span></span>
                            </a>
                        @endif
                    @endforeach
                </div>

                @if ($video?->youtube_id)
                    <div x-data="{ play: false }" class="mt-3 overflow-hidden rounded-[1.25rem] bg-kakao sm:mt-4 sm:rounded-[1.75rem]">
                        <div class="relative aspect-video">
                            <template x-if="play">
                                <iframe class="absolute inset-0 size-full" src="https://www.youtube-nocookie.com/embed/{{ $video->youtube_id }}?autoplay=1" title="{{ $video->title }}" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>
                            </template>
                            <button type="button" x-show="! play" x-on:click="play = true" class="group absolute inset-0 flex items-center justify-center" aria-label="Putar video {{ $video->title }}">
                                <img src="https://i.ytimg.com/vi/{{ $video->youtube_id }}/hqdefault.jpg" alt="" class="absolute inset-0 size-full object-cover opacity-80" loading="lazy">
                                <span class="relative flex size-20 items-center justify-center rounded-full bg-madu text-kakao shadow-xl transition motion-safe:group-hover:scale-105"><x-icon name="play" class="size-8 fill-current" /></span>
                            </button>
                        </div>
                        <p class="px-6 py-4 font-bold text-krim">{{ $video->title }}</p>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- 5. BERITA (kartu krim) | PENGUMUMAN + AGENDA (kartu kakao) --}}
    <section class="py-8 sm:py-12 lg:py-20">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-[1.9fr_1fr] lg:gap-12 lg:px-8">
            <div>
                <x-site.section-title eyebrow="Kabar sekolah" title="Berita terbaru" :href="route('news.index')" />
                @if ($posts->isEmpty())
                    <x-site.empty class="mt-6" icon="newspaper" title="Belum ada berita" />
                @else
                    <div class="mt-6 grid grid-cols-2 gap-3 sm:mt-8 sm:gap-5 lg:mt-10">
                        @foreach ($posts->take(2) as $post)
                            @include('public.partials.post-card', ['post' => $post])
                        @endforeach
                    </div>
                @endif
            </div>

            <aside class="grid gap-4 sm:grid-cols-2 lg:block lg:space-y-5 lg:pt-14">
                <div class="rounded-[1.25rem] bg-kakao p-5 text-krim sm:rounded-[1.75rem] sm:p-6">
                    <p class="text-xs font-extrabold tracking-[0.08em] text-madu uppercase sm:text-sm">Agenda terdekat</p>
                    <ul class="mt-4 space-y-3.5">
                        @forelse ($events as $event)
                            <li class="flex items-center gap-4">
                                <x-site.date-block :date="$event->start_at" size="sm" />
                                <span class="min-w-0">
                                    <span class="block text-[0.9375rem] leading-snug font-bold text-krim">{{ $event->title }}</span>
                                    <span class="block text-xs text-latte sm:text-sm">{{ $event->is_holiday ? 'Libur' : $event->start_at->format('H.i').($event->end_at ? ' – '.$event->end_at->format('H.i') : '') }}{{ $event->location ? ' · '.$event->location : '' }}</span>
                                </span>
                            </li>
                        @empty
                            <li class="text-latte">Belum ada agenda terdekat.</li>
                        @endforelse
                    </ul>
                    <a href="{{ route('agenda') }}" class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-full border border-kakao-garis px-4 py-2.5 text-sm font-bold text-krim transition hover:bg-kakao-garis"><x-icon name="calendar-days" class="size-4" /> Buka kalender pendidikan</a>
                </div>

                @if ($announcements->isNotEmpty())
                    <div class="rounded-[1.25rem] bg-krim p-5 sm:rounded-[1.75rem] sm:p-6">
                        <div class="flex items-center justify-between gap-3">
                            <p class="eyebrow">Pengumuman</p>
                            @if (Route::has('site.announcements'))<a href="{{ route('site.announcements') }}" class="text-sm font-extrabold text-cokelat hover:text-kakao">Semua</a>@endif
                        </div>
                        <ul class="mt-5 space-y-4">
                            @foreach ($announcements as $announcement)
                                <li class="flex gap-3">
                                    <span @class(['mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-xl', 'bg-jambu-soft text-jambu' => $announcement->is_urgent, 'bg-pasir text-cokelat' => ! $announcement->is_urgent])><x-icon name="megaphone" class="size-4" /></span>
                                    <span class="min-w-0">
                                        <span class="block text-xs font-semibold text-redup">{{ $announcement->is_urgent ? 'Penting · ' : '' }}{{ $announcement->published_at->diffForHumans() }}</span>
                                        <span class="mt-0.5 block leading-snug font-bold text-kakao">{{ $announcement->title }}</span>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </aside>
        </div>
    </section>

    {{-- 6. PRESTASI SEKOLAH --}}
    @if ($achievements->isNotEmpty())
        <section class="py-8 sm:py-12 lg:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-site.section-title eyebrow="Prestasi" title="Prestasi sekolah" lead="Kebanggaan bersama anak, guru, dan orang tua." :href="route('profile.achievements')" />
                <div class="mt-6 grid grid-cols-2 gap-3 sm:mt-8 sm:gap-5 md:grid-cols-4 lg:mt-10">
                    @foreach ($achievements as $achievement)
                        <x-site.card class="overflow-hidden">
                            @if ($achievement->photo)
                                <img src="{{ $achievement->photo_thumb_url }}" alt="" class="aspect-[4/3] w-full object-cover" loading="lazy">
                            @else
                                <x-site.illustration icon="trophy" :tone="['kuning', 'hijau', 'biru', 'jambu'][$loop->index % 4]" class="aspect-[4/3] w-full" />
                            @endif
                            <div class="p-3 sm:p-5">
                                <x-site.badge color="kuning">{{ \Illuminate\Support\Str::after($achievement->level_label, 'Tingkat ') }} · {{ $achievement->year }}</x-site.badge>
                                <h3 class="mt-2 line-clamp-3 font-display text-[0.9375rem] leading-snug font-bold text-tinta sm:mt-3 sm:text-lg">{{ $achievement->title }}</h3>
                                @if ($achievement->achiever)<p class="mt-1 text-xs text-slate-500 sm:text-sm">{{ $achievement->achiever }}</p>@endif
                            </div>
                        </x-site.card>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 8. KATA AYAH DAN BUNDA --}}
    @if ($testimonials->isNotEmpty())
        <section class="overflow-hidden py-8 sm:py-12 lg:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-site.section-title eyebrow="Testimoni" title="Kata Ayah dan Bunda" />
                <div class="-mx-4 mt-4 flex snap-x gap-4 overflow-x-auto px-4 pt-4 pb-6 sm:mt-6 sm:gap-6 [scrollbar-width:thin] sm:mx-0 sm:px-1">
                    @foreach ($testimonials as $testimonial)
                        <x-site.sticky-note class="w-[16.5rem] shrink-0 snap-start sm:w-[21rem]" :quote="$testimonial->content" :name="$testimonial->name" :role="$testimonial->relation"
                            :color="['kuning', 'hijau', 'jambu', 'biru'][$loop->index % 4]" :tilt="$loop->odd ? 'left' : 'right'" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 9. BEKERJA SAMA DENGAN --}}
    @if ($partners->isNotEmpty())
        <section class="border-y border-pasir py-8">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-10 gap-y-4 px-4 sm:px-6 lg:px-8">
                <p class="text-sm text-slate-500">Bekerja sama dengan</p>
                @foreach ($partners as $partner)
                    @php $tag = $partner->url ? 'a' : 'span'; @endphp
                    <{{ $tag }} @if ($partner->url) href="{{ $partner->url }}" target="_blank" rel="noopener" @endif class="flex items-center gap-2 font-display text-lg font-bold text-slate-500 transition hover:text-brand-800">
                        @if ($partner->logo)<img src="{{ $partner->logo_thumb_url ?? $partner->logo_url }}" alt="" class="h-8 w-auto grayscale" loading="lazy">@endif
                        {{ $partner->name }}
                    </{{ $tag }}>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 10. AJAKAN PPDB --}}
    @include('public.partials.cta', ['period' => $period, 'whatsapp' => $whatsapp])
</x-layouts.public>
