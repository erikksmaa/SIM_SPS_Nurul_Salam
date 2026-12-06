@php
    $grade = setting('accreditation_grade');
    $accreditation = $grade ? 'Terakreditasi '.$grade.(setting('accreditation_predicate') ? ' ('.setting('accreditation_predicate').')' : '') : setting('level');
    $panels = [
        'amber' => ['bg-mentari text-tinta', 'border-amber-500/40', 'text-tinta'],
        'emerald' => ['bg-brand-700 text-white', 'border-brand-900/50', 'text-white'],
        'sky' => ['bg-langit text-white', 'border-sky-800/40', 'text-white'],
        'pink' => ['bg-jambu text-white', 'border-rose-800/40', 'text-white'],
        'violet' => ['bg-violet-500 text-white', 'border-violet-800/40', 'text-white'],
    ];
    $panelOrder = ['amber', 'emerald', 'sky'];
    $programTones = ['bg-brand-700 text-white', 'bg-langit text-white', 'bg-sky-400 text-white', 'bg-jambu text-white', 'bg-mentari text-tinta', 'bg-brand-500 text-white'];
    $programIcons = ['blocks', 'book-open', 'messages-square', 'utensils', 'users-round', 'chart-column'];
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

    {{-- 1. HERO papan tulis: label akreditasi, judul + slider, tombol, angka --}}
    <section class="relative overflow-hidden border-b-[10px] border-brand-500 bg-brand-800 bg-titik text-white">
        <div class="relative mx-auto grid max-w-7xl items-center gap-10 px-4 pt-14 pb-12 sm:px-6 lg:grid-cols-[1.15fr_1fr] lg:px-8 lg:pt-20 lg:pb-14">
            <div x-data="{ active: 0, count: {{ count($slides) }}, timer: null,
                    start() { if (this.count < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return; this.timer = setInterval(() => this.active = (this.active + 1) % this.count, 6500) },
                    stop() { clearInterval(this.timer) } }"
                 x-init="start()" x-on:mouseenter="stop()" x-on:mouseleave="start()" x-on:focusin="stop()">
                <p class="flex flex-wrap items-center gap-x-3 gap-y-1 font-display text-lg font-bold text-mentari">
                    @if ($accreditation)<span>{{ $accreditation }}</span>@endif
                    @if ($accreditation && setting('npsn'))<span class="text-white/35" aria-hidden="true">/</span>@endif
                    @if (setting('npsn'))<span>NPSN {{ setting('npsn') }}</span>@endif
                </p>

                <div class="relative mt-5 grid">
                    @foreach ($slides as $index => $slide)
                        <div class="col-start-1 row-start-1 transition duration-500" x-bind:class="active === {{ $index }} ? 'opacity-100' : 'pointer-events-none opacity-0'" @if ($index > 0) x-cloak @endif x-bind:aria-hidden="(active !== {{ $index }}).toString()">
                            @if ($index === 0)
                                <h1 class="font-display text-[2.5rem] leading-[1.12] font-bold sm:text-6xl lg:text-[4rem]">{{ $slide['title'] }}</h1>
                            @else
                                <p class="font-display text-[2.5rem] leading-[1.12] font-bold sm:text-6xl lg:text-[4rem]">{{ $slide['title'] }}</p>
                            @endif
                            <svg class="mt-3 h-3.5 w-64 max-w-full sm:w-96" viewBox="0 0 400 14" preserveAspectRatio="none" fill="none" aria-hidden="true"><path d="M3 9c60-6 120-8 190-4s140 6 204-2" stroke="#F5B52E" stroke-width="5" stroke-linecap="round"/></svg>
                            @if ($slide['subtitle'])<p class="mt-6 max-w-xl text-lg leading-relaxed text-white/85">{{ $slide['subtitle'] }}</p>@endif
                        </div>
                    @endforeach
                </div>

                <div class="mt-9 flex flex-wrap gap-4">
                    <a href="{{ route('ppdb.info') }}" class="btn-ppdb px-7 py-3.5 text-base">Daftar PPDB{{ $period ? ' '.\Illuminate\Support\Str::before($period->academic_year, '/') : '' }}</a>
                    <a href="{{ route('profile.history') }}" class="inline-flex items-center justify-center rounded-full border border-white/45 px-7 py-3.5 text-base font-semibold text-white transition hover:bg-white/10">Kenali sekolah kami</a>
                </div>

                @if (count($slides) > 1)
                    <div class="mt-8 flex items-center gap-2" role="group" aria-label="Pilih slide">
                        @foreach ($slides as $index => $slide)
                            <button type="button" x-on:click="active = {{ $index }}" class="h-2.5 rounded-full transition-all" x-bind:class="active === {{ $index }} ? 'w-8 bg-mentari' : 'w-2.5 bg-white/35 hover:bg-white/60'" aria-label="Slide {{ $index + 1 }}" x-bind:aria-current="active === {{ $index }} ? 'true' : 'false'"></button>
                        @endforeach
                    </div>
                @endif

                <dl class="mt-10 grid grid-cols-2 gap-x-6 gap-y-5 border-t border-dashed border-white/25 pt-8 sm:grid-cols-4">
                    @foreach (array_filter([
                        [$stats['students'], 'Anak aktif'],
                        [$stats['teachers'], 'Guru'],
                        [$stats['groups'], 'Rombel'],
                        $stats['alumni'] > 0 ? [$stats['alumni'].'+', 'Alumni'] : null,
                    ]) as [$value, $label])
                        <div>
                            <dt class="sr-only">{{ $label }}</dt>
                            <dd class="font-display text-4xl leading-none font-bold">{{ $value }}</dd>
                            <dd class="mt-1.5 text-sm text-white/75" aria-hidden="true">{{ $label }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            {{-- Ilustrasi asli SPS Nurul Salam: gedung sekolah kecil, matahari, awan, layang-layang, pohon --}}
            <div class="relative mx-auto hidden w-full max-w-lg lg:block" aria-hidden="true">
                <svg viewBox="0 0 480 420" class="w-full" fill="none">
                    <circle cx="392" cy="78" r="38" fill="#F5B52E"/>
                    <g stroke="#F5B52E" stroke-width="7" stroke-linecap="round">
                        <path d="M392 18v-10M392 148v-10M332 78h-10M462 78h-10M350 36l-7-7M441 127l-7-7M434 36l7-7M343 127l7-7"/>
                    </g>
                    <g fill="#FFFDF6" opacity=".95">
                        <ellipse cx="120" cy="70" rx="44" ry="20"/><ellipse cx="156" cy="58" rx="32" ry="22"/><ellipse cx="88" cy="62" rx="24" ry="16"/>
                    </g>
                    <path d="M282 170l30-42 26 44-28 40z" fill="#3E8ED0"/>
                    <path d="M312 128l-2 84M282 170l56 2" stroke="#FFFDF6" stroke-width="2.5"/>
                    <path d="M310 212c-8 18 10 26 0 44s8 26-4 40" stroke="#FFFDF6" stroke-width="2.5" stroke-linecap="round" stroke-dasharray="2 7"/>
                    <path d="M298 236l-12-6 2 13zM304 268l-13-2 6 12z" fill="#E2577F"/>
                    <path d="M0 360c80-34 170-44 250-36s170 22 230 6v90H0z" fill="#6E4628"/>
                    <path d="M0 384c90-22 190-26 280-16s150 14 200 4v48H0z" fill="#855836"/>
                    <rect x="150" y="226" width="190" height="130" rx="8" fill="#FFFDF6"/>
                    <path d="M136 232l109-74 109 74z" fill="#E2577F"/>
                    <path d="M136 232l109-74 109 74" stroke="#B83E62" stroke-width="5" stroke-linejoin="round"/>
                    <circle cx="245" cy="200" r="15" fill="#FDF0CF" stroke="#F5B52E" stroke-width="5"/>
                    <path d="M245 192v8l5 4" stroke="#5C391E" stroke-width="3" stroke-linecap="round"/>
                    <rect x="220" y="288" width="50" height="68" rx="25" fill="#5C391E"/>
                    <rect x="170" y="258" width="38" height="34" rx="6" fill="#DCECF8" stroke="#3E8ED0" stroke-width="4"/>
                    <rect x="282" y="258" width="38" height="34" rx="6" fill="#DCECF8" stroke="#3E8ED0" stroke-width="4"/>
                    <path d="M189 258v34M301 258v34" stroke="#3E8ED0" stroke-width="3"/>
                    <path d="M345 158v-80" stroke="#FFFDF6" stroke-width="4" stroke-linecap="round"/>
                    <path d="M347 80c14-6 22 6 36 0v26c-14 6-22-6-36 0z" fill="#F5B52E"/>
                    <circle cx="80" cy="282" r="40" fill="#8FB573"/>
                    <circle cx="58" cy="306" r="26" fill="#7FA663"/>
                    <circle cx="104" cy="304" r="28" fill="#9CC27F"/>
                    <path d="M82 320v40" stroke="#5C391E" stroke-width="9" stroke-linecap="round"/>
                    <circle cx="70" cy="272" r="5" fill="#E2577F"/><circle cx="96" cy="290" r="5" fill="#E2577F"/><circle cx="62" cy="300" r="4" fill="#E2577F"/>
                    <g fill="#F5B52E"><path d="M410 300l4 9 9 4-9 4-4 9-4-9-9-4 9-4z"/><path d="M40 170l3 6 6 3-6 3-3 6-3-6-6-3 6-3z"/></g>
                </svg>
            </div>
        </div>
    </section>

    {{-- 2. SAMBUTAN KEPALA SEKOLAH --}}
    @if ($headmaster && filled($headmaster['message']))
        <section class="py-16 sm:py-20">
            <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-[20rem_1fr] lg:gap-16 lg:px-8">
                <x-site.polaroid :src="$headmaster['photo']" :alt="$headmaster['name']" :caption="$headmaster['name']" :sub="$headmaster['role']" icon="user-round" tone="hijau" class="mx-auto w-full max-w-[18rem] lg:max-w-none" />
                <div>
                    <x-site.section-title title="Sambutan kepala sekolah" />
                    <div class="mt-6 space-y-4 text-lg leading-relaxed text-slate-600">
                        @foreach (preg_split('/\R{2,}|\R/u', trim($headmaster['message'])) as $paragraph)
                            @if (filled($paragraph))<p>{{ $paragraph }}</p>@endif
                        @endforeach
                    </div>
                    <a href="{{ route('profile.history') }}" class="group mt-7 inline-flex items-center gap-1 font-bold text-brand-800 hover:text-brand-600">Baca sejarah dan profil sekolah <x-icon name="chevron-right" class="size-4 transition-transform motion-safe:group-hover:translate-x-0.5" /></a>
                </div>
            </div>
        </section>
    @endif

    {{-- 3. KELAS SESUAI TAHAP USIA + strip info --}}
    @if ($groups->isNotEmpty())
        <section class="bg-krem py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-site.section-title title="Kelas sesuai tahap usia" lead="Setiap jenjang didampingi guru kelas dengan jumlah anak per kelas yang terbatas." :href="route('site.learning')" link="Lihat pembelajaran" />
                <div @class(['mt-10 grid gap-6', 'md:grid-cols-2' => $groups->count() === 2, 'md:grid-cols-3' => $groups->count() >= 3])>
                    @foreach ($groups as $group)
                        @php [$panel, $edge, $ink] = $panels[$group->color] ?? $panels[$panelOrder[$loop->index % 3]]; @endphp
                        <article class="flex flex-col rounded-3xl border-l-8 {{ $edge }} {{ $panel }} p-6 shadow-[0_6px_0_rgba(42,30,24,0.12)]">
                            <p class="text-sm font-bold">Usia {{ $group->age_range }}</p>
                            <div class="mt-5 flex-1 rounded-2xl border-2 border-tinta bg-white p-5 text-tinta">
                                <p class="flex items-baseline gap-2 border-b border-krem-tua pb-3"><span class="text-xs text-slate-500">Kelas</span> <span class="font-display text-2xl font-bold">{{ $group->name }}</span></p>
                                <p class="mt-3 line-clamp-3 text-[0.9375rem] text-slate-600">{{ $group->public_description ?: 'Kelas untuk anak usia '.$group->age_range.' dengan pembelajaran melalui bermain.' }}</p>
                                <p class="mt-3 border-t border-krem-tua pt-3 text-sm font-semibold">{{ $group->students_count }} dari {{ $group->capacity }} kursi terisi</p>
                            </div>
                            <a href="{{ route('site.learning.show', $group) }}" class="group mt-5 inline-flex items-center gap-1 text-sm font-bold {{ $ink }} hover:underline">Lihat pembelajaran <x-icon name="chevron-right" class="size-4 transition-transform motion-safe:group-hover:translate-x-0.5" /></a>
                        </article>
                    @endforeach
                </div>
                <x-site.info-strip class="mt-8" :items="[
                    ['icon' => 'id-card', 'label' => 'NPSN', 'value' => setting('npsn')],
                    ['icon' => 'medal', 'label' => 'Akreditasi', 'value' => $grade ? trim($grade.' '.(setting('accreditation_predicate') ? '('.setting('accreditation_predicate').')' : '')) : null],
                    ['icon' => 'book-open', 'label' => 'Kurikulum', 'value' => setting('curriculum')],
                    ['icon' => 'building-2', 'label' => 'Berdiri sejak', 'value' => setting('founded_year')],
                ]" />
            </div>
        </section>
    @endif

    {{-- 4. PROGRAM UNGGULAN --}}
    @if ($programs)
        <section class="py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-site.section-title title="Program unggulan" lead="Yang membuat hari-hari anak di sekolah kami berbeda." :href="route('site.activities')" link="Kegiatan anak" />
                <div class="mt-10 grid gap-x-8 gap-y-9 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($programs as $program)
                        <div class="flex gap-5">
                            <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl shadow-[0_4px_0_rgba(42,30,24,0.15)] {{ $programTones[$loop->index % count($programTones)] }}">
                                <x-icon :name="$program['icon'] ?? $programIcons[$loop->index % count($programIcons)]" class="size-6" />
                            </span>
                            <div>
                                <h3 class="font-display text-xl font-bold text-tinta">{{ $program['name'] }}</h3>
                                @if ($program['description'])<p class="mt-1.5 text-slate-600">{{ $program['description'] }}</p>@endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 5. BERITA TERBARU | PENGUMUMAN + AGENDA TERDEKAT --}}
    <section class="bg-krem py-16 sm:py-20">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-[1.9fr_1fr] lg:px-8">
            <div>
                <x-site.section-title title="Berita terbaru" :href="route('news.index')" />
                @if ($posts->isEmpty())
                    <x-site.empty class="mt-8" icon="newspaper" title="Belum ada berita" />
                @else
                    @php $lead = $posts->first(); @endphp
                    <article class="group mt-8 grid items-center gap-6 sm:grid-cols-2">
                        <a href="{{ route('news.show', $lead) }}" class="block aspect-[4/3] overflow-hidden rounded-3xl bg-white ring-1 ring-krem-tua">
                            @if ($lead->cover_url)
                                <img src="{{ $lead->cover_url }}" alt="" class="size-full object-cover transition duration-500 motion-safe:group-hover:scale-105" loading="lazy">
                            @else
                                <x-site.illustration icon="newspaper" tone="kuning" class="size-full" />
                            @endif
                        </a>
                        <div>
                            <p class="flex items-center gap-2 text-sm text-slate-500"><x-site.badge :color="$lead->type === 'artikel' ? 'biru' : 'hijau'">{{ ucfirst($lead->type) }}</x-site.badge> {{ tanggal($lead->published_at, 'd F Y') }}</p>
                            <h3 class="mt-3 font-display text-2xl leading-snug font-bold text-tinta sm:text-[1.75rem]"><a href="{{ route('news.show', $lead) }}" class="hover:text-brand-700">{{ $lead->title }}</a></h3>
                            @if ($lead->excerpt)<p class="mt-3 line-clamp-3 text-slate-600">{{ $lead->excerpt }}</p>@endif
                        </div>
                    </article>
                    @if ($posts->count() > 1)
                        <div class="mt-10 grid gap-8 sm:grid-cols-2">
                            @foreach ($posts->skip(1) as $post)
                                @include('public.partials.post-card', ['post' => $post])
                            @endforeach
                        </div>
                    @endif
                @endif
            </div>

            <aside>
                @if ($announcements->isNotEmpty())
                    <x-site.section-title title="Pengumuman" :href="Route::has('site.announcements') ? route('site.announcements') : null" link="Semua" />
                    <ul class="mt-8 space-y-3">
                        @foreach ($announcements as $announcement)
                            <li class="flex gap-4 rounded-3xl border border-krem-tua bg-white p-4">
                                <span @class(['flex size-11 shrink-0 items-center justify-center rounded-xl', 'bg-jambu-soft text-jambu' => $announcement->is_urgent, 'bg-mentari-soft text-amber-700' => ! $announcement->is_urgent])><x-icon name="megaphone" class="size-5" /></span>
                                <span class="min-w-0">
                                    <span class="block text-xs text-slate-500">{{ $announcement->is_urgent ? 'Penting · ' : '' }}{{ $announcement->published_at->diffForHumans() }}</span>
                                    <span class="mt-0.5 block leading-snug font-semibold text-tinta">{{ $announcement->title }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <h3 @class(['font-display text-xl font-bold text-tinta', 'mt-10' => $announcements->isNotEmpty()])>Agenda terdekat</h3>
                <ul class="mt-5 space-y-3">
                    @forelse ($events as $event)
                        <li class="flex items-center gap-4">
                            <x-site.date-block :date="$event->start_at" size="sm" />
                            <span class="min-w-0">
                                <span class="block font-semibold text-tinta">{{ $event->title }}</span>
                                <span class="block text-sm text-slate-500">{{ $event->is_holiday ? 'Libur' : $event->start_at->format('H.i').($event->end_at ? ' – '.$event->end_at->format('H.i') : '') }}{{ $event->location ? ' · '.$event->location : '' }}</span>
                            </span>
                        </li>
                    @empty
                        <li class="text-slate-500">Belum ada agenda terdekat.</li>
                    @endforelse
                </ul>
                <a href="{{ route('agenda') }}" class="btn-outline-pill mt-6 w-full border-krem-tua"><x-icon name="calendar-days" class="size-4" /> Buka kalender pendidikan</a>
            </aside>
        </div>
    </section>

    {{-- 6. PRESTASI SEKOLAH --}}
    @if ($achievements->isNotEmpty())
        <section class="py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-site.section-title title="Prestasi sekolah" lead="Kebanggaan bersama anak, guru, dan orang tua." :href="route('profile.achievements')" />
                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($achievements as $achievement)
                        <x-site.card class="overflow-hidden">
                            @if ($achievement->photo)
                                <img src="{{ $achievement->photo_thumb_url }}" alt="" class="aspect-[4/3] w-full object-cover" loading="lazy">
                            @else
                                <x-site.illustration icon="trophy" :tone="['kuning', 'hijau', 'biru', 'jambu'][$loop->index % 4]" class="aspect-[4/3] w-full" />
                            @endif
                            <div class="p-5">
                                <x-site.badge color="kuning">{{ \Illuminate\Support\Str::after($achievement->level_label, 'Tingkat ') }} · {{ $achievement->year }}</x-site.badge>
                                <h3 class="mt-3 font-display text-lg leading-snug font-bold text-tinta">{{ $achievement->title }}</h3>
                                @if ($achievement->achiever)<p class="mt-1 text-slate-500">{{ $achievement->achiever }}</p>@endif
                            </div>
                        </x-site.card>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 7. CERITA DARI KELAS (galeri) --}}
    @if ($albums || $video)
        <section class="bg-brand-800 bg-titik py-16 text-white sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-site.section-title title="Cerita dari kelas" lead="Dokumentasi kegiatan terbaru anak-anak." :href="route('gallery')" link="Buka galeri" dark />
                <div class="mt-10 grid items-start gap-10 lg:grid-cols-[1.25fr_1fr]">
                    @if ($video?->youtube_id)
                        <div x-data="{ play: false }" class="overflow-hidden rounded-3xl bg-black/25 ring-1 ring-white/10">
                            <div class="relative aspect-video">
                                <template x-if="play">
                                    <iframe class="absolute inset-0 size-full" src="https://www.youtube-nocookie.com/embed/{{ $video->youtube_id }}?autoplay=1" title="{{ $video->title }}" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>
                                </template>
                                <button type="button" x-show="! play" x-on:click="play = true" class="group absolute inset-0 flex items-center justify-center" aria-label="Putar video {{ $video->title }}">
                                    <img src="https://i.ytimg.com/vi/{{ $video->youtube_id }}/hqdefault.jpg" alt="" class="absolute inset-0 size-full object-cover opacity-80" loading="lazy">
                                    <span class="relative flex size-20 items-center justify-center rounded-full bg-mentari text-tinta shadow-xl transition motion-safe:group-hover:scale-105"><x-icon name="play" class="size-8 fill-current" /></span>
                                </button>
                            </div>
                            <p class="px-5 py-4 font-semibold">{{ $video->title }}</p>
                        </div>
                    @elseif ($albums)
                        <a href="{{ route('gallery') }}" class="group block overflow-hidden rounded-3xl ring-1 ring-white/10">
                            <img src="{{ $albums[0]['cover'] }}" alt="{{ $albums[0]['name'] }}" class="aspect-video w-full object-cover transition duration-500 motion-safe:group-hover:scale-105" loading="lazy">
                        </a>
                    @endif

                    @if ($albums)
                        <div class="grid grid-cols-2 gap-x-5 gap-y-8 pt-3">
                            @foreach ($albums as $album)
                                <a href="{{ route('gallery') }}" class="block">
                                    <x-site.polaroid :src="$album['cover']" :alt="$album['name']" :caption="$album['name']" :sub="$album['date']" :tilt="$loop->odd ? 'left' : 'right'" ratio="aspect-[5/4]" />
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- 8. KATA AYAH DAN BUNDA --}}
    @if ($testimonials->isNotEmpty())
        <section class="overflow-hidden py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-site.section-title title="Kata Ayah dan Bunda" />
                <div class="-mx-4 mt-10 flex snap-x gap-6 overflow-x-auto px-4 pt-4 pb-8 [scrollbar-width:thin] sm:mx-0 sm:px-1">
                    @foreach ($testimonials as $testimonial)
                        <x-site.sticky-note class="w-[19rem] shrink-0 snap-start sm:w-[22rem]" :quote="$testimonial->content" :name="$testimonial->name" :role="$testimonial->relation"
                            :color="['kuning', 'hijau', 'jambu', 'biru'][$loop->index % 4]" :tilt="$loop->odd ? 'left' : 'right'" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 9. BEKERJA SAMA DENGAN --}}
    @if ($partners->isNotEmpty())
        <section class="border-y border-krem-tua py-8">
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
