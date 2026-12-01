<x-layouts.public>
    @php
        /* Headline multicolor: kata ke-2 kuning bergaris bawah, kata kedua terakhir jambu, kata terakhir dalam kapsul. */
        $heroWords = preg_split('/\s+/u', trim((string) setting('hero_title')), -1, PREG_SPLIT_NO_EMPTY);
        $heroCount = count($heroWords);
        $sunIndex = $heroCount >= 4 ? 1 : ($heroCount === 3 ? 0 : null);
        $pinkIndex = $heroCount >= 3 ? $heroCount - 2 : null;
        $pillIndex = $heroCount >= 2 ? $heroCount - 1 : null;
    @endphp

    {{-- HERO --}}
    <section class="relative overflow-hidden bg-cream">
        {{-- Ornamen latar: blob mentega, orbit putus-putus, per spiral emas --}}
        <svg class="pointer-events-none absolute -top-24 -right-28 w-[34rem] text-mentari-soft" viewBox="-100 -100 200 200" aria-hidden="true">
            <path fill="currentColor" d="M44.7,-62.2C57.3,-52.6,66.4,-39.1,71.3,-23.9C76.2,-8.7,76.9,8.2,70.9,22.1C64.9,36,52.2,46.9,38.3,55.8C24.4,64.7,9.3,71.6,-6.6,72.9C-22.5,74.2,-39.2,69.9,-51.5,59.9C-63.8,49.9,-71.7,34.2,-74.8,17.6C-77.9,1,-76.2,-16.5,-68.5,-30.3C-60.8,-44.1,-47.1,-54.2,-32.8,-63C-18.5,-71.8,-3.6,-79.3,10.4,-77.3C24.4,-75.3,32.1,-71.8,44.7,-62.2Z"/>
        </svg>
        <svg class="pointer-events-none absolute -bottom-32 -left-32 w-[26rem] rotate-45 text-mentari-soft" viewBox="-100 -100 200 200" aria-hidden="true">
            <path fill="currentColor" d="M39.5,-53.6C51.9,-45.2,63.2,-34.4,68.4,-20.9C73.6,-7.4,72.7,8.8,66.3,22.3C59.9,35.8,48,46.6,34.6,55.1C21.2,63.6,6.3,69.8,-9.2,70.2C-24.7,70.6,-40.8,65.2,-52.4,54.6C-64,44,-71.1,28.2,-72.9,12.1C-74.7,-4,-71.2,-20.4,-62.6,-33.2C-54,-46,-40.3,-55.2,-26.6,-62.9C-12.9,-70.6,0.8,-76.8,13.6,-74.3C26.4,-71.8,27.1,-62,39.5,-53.6Z"/>
        </svg>
        <svg class="pointer-events-none absolute bottom-6 left-[44%] hidden size-44 text-brand-200 lg:block" viewBox="0 0 160 160" fill="none" stroke="currentColor" stroke-dasharray="5 7" aria-hidden="true">
            <circle cx="80" cy="80" r="26" stroke-width="1.5"/>
            <circle cx="80" cy="80" r="50" stroke-width="1.25"/>
            <circle cx="80" cy="80" r="74" stroke-width="1"/>
        </svg>
        <svg class="pointer-events-none absolute top-16 left-[46%] hidden w-24 text-mentari lg:block" viewBox="0 0 90 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true">
            <path d="M3 12q7.5-14 15 0t15 0 15 0 15 0 15 0 9 0"/>
        </svg>

        <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-4 pt-12 pb-24 sm:px-6 lg:grid-cols-[1.1fr_1fr] lg:px-8 lg:pt-16 lg:pb-28">
            <div class="animate-rise">
                <p class="inline-flex items-center gap-2 rounded-full bg-mentari-soft px-3 py-1 text-sm font-semibold text-amber-800 ring-1 ring-mentari/40">
                    <x-icon name="sparkles" class="size-4 text-amber-600" /> {{ setting('level') }}
                </p>

                <h1 class="mt-6 font-display text-[2.75rem] leading-[1.12] font-semibold text-brand-900 sm:text-6xl lg:text-[4.25rem]">
                    @foreach ($heroWords as $i => $word)
                        @if ($i === $sunIndex)
                            <span class="relative inline-block text-mentari">{{ $word }}<svg class="absolute -bottom-2 left-0 h-3 w-full" viewBox="0 0 200 16" preserveAspectRatio="none" fill="none" aria-hidden="true"><path d="M3 11C40 4 80 3 120 6s60 6 77-1" stroke="#F5B52E" stroke-width="5" stroke-linecap="round"/></svg></span>
                        @elseif ($i === $pinkIndex)
                            <span class="text-jambu">{{ $word }}</span>
                        @elseif ($i === $pillIndex)
                            <span class="inline-block rounded-full border-2 border-mentari bg-mentari-soft/50 px-4 py-0.5">{{ $word }}</span>
                        @else
                            {{ $word }}
                        @endif
                    @endforeach
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-slate-600">{{ setting('hero_subtitle') }}</p>

                <div class="mt-9 flex flex-wrap items-center gap-4">
                    <span class="relative inline-block rounded-2xl border border-dashed border-brand-300 p-1">
                        <a href="{{ route('ppdb.info') }}" class="btn rounded-xl bg-brand-700 px-6 py-3.5 text-base text-white shadow-lg shadow-brand-900/20 hover:bg-brand-800">
                            Daftarkan Ananda <x-icon name="arrow-up-right" class="size-5" />
                        </a>
                        {{-- Panah doodle melingkar --}}
                        <svg class="pointer-events-none absolute -top-8 -right-16 hidden w-16 text-brand-400 sm:block" viewBox="0 0 110 60" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M104 8C84 4 62 10 60 26c-2 14 16 16 18 4 2-10-14-14-26-6C36 34 22 44 10 52"/>
                            <path d="M10 52l3-11M10 52l11-1"/>
                        </svg>
                    </span>
                    <a href="{{ route('programs') }}" class="btn rounded-xl border border-tinta bg-white px-6 py-3.5 text-base text-tinta hover:bg-brand-50">Lihat program belajar</a>
                </div>

                {{-- Lencana kepercayaan + bento statistik --}}
                <div class="mt-12 grid grid-cols-3 gap-3 xl:grid-cols-[1.4fr_1fr_1fr_1fr]">
                    <div class="col-span-3 flex items-center gap-3 rounded-2xl bg-white p-4 ring-1 ring-brand-100 xl:col-span-1">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><x-icon name="badge-check" class="size-6" /></span>
                        <span class="min-w-0">
                            <span class="block text-sm leading-tight font-bold text-tinta">Terdaftar Resmi Kemendikbud</span>
                            <span class="block text-xs text-slate-500">NPSN {{ setting('npsn') }}</span>
                            <span class="mt-1 flex gap-0.5 text-mentari" aria-label="5 bintang">
                                @for ($s = 0; $s < 5; $s++)<x-icon name="star" class="size-3.5 fill-current" />@endfor
                            </span>
                        </span>
                    </div>
                    <div class="rounded-2xl bg-brand-600 p-4 text-white">
                        <p class="font-display text-3xl leading-none font-semibold">{{ $stats['students'] }}</p>
                        <p class="mt-1.5 text-xs text-brand-100">Peserta didik aktif</p>
                    </div>
                    <div class="rounded-2xl bg-mentari p-4 text-tinta">
                        <p class="font-display text-3xl leading-none font-semibold">{{ $stats['teachers'] }}</p>
                        <p class="mt-1.5 text-xs text-tinta/75">Pendidik</p>
                    </div>
                    <div class="rounded-2xl bg-jambu-soft p-4 text-rose-900">
                        <p class="font-display text-3xl leading-none font-semibold">{{ $stats['groups'] }}</p>
                        <p class="mt-1.5 text-xs text-rose-900/75">Kelompok belajar</p>
                    </div>
                </div>
            </div>

            {{-- Jadwal sehari: konten paling khas sebuah PAUD --}}
            <div class="relative animate-rise [animation-delay:150ms]">
                <div class="relative overflow-hidden rounded-[2.25rem] border-4 border-mentari-soft bg-brand-700 p-8 pb-16 text-white shadow-2xl shadow-brand-900/25 sm:pb-20">
                    <div class="pointer-events-none absolute inset-0 bg-kawung-light opacity-30"></div>
                    {{-- Buku chalkboard line-art --}}
                    <svg class="pointer-events-none absolute top-6 right-6 w-24 text-white/30" viewBox="0 0 88 60" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 14c12-6 26-6 38 0v38c-12-6-26-6-38 0z"/>
                        <path d="M44 14c12-6 26-6 38 0v38c-12-6-26-6-38 0"/>
                        <path d="M13 22c8-3 16-3 24 0M13 30c8-3 16-3 24 0M13 38c8-3 16-3 24 0M51 22c8-3 16-3 24 0M51 30c8-3 16-3 24 0"/>
                        <path d="M70 2l2 5 5 2-5 2-2 5-2-5-5-2 5-2z"/>
                    </svg>
                    <div class="relative">
                        <p class="font-display text-2xl font-semibold">Sehari di Nurul Salam</p>
                        <p class="mt-1 flex items-center gap-1.5 text-sm text-brand-100/80"><x-icon name="clock" class="size-4" /> {{ setting('opening_hours') }}</p>
                        <ol class="mt-7 space-y-5">
                            @foreach ([
                                ['07.30', 'Penyambutan & salam', 'Guru menyambut anak di gerbang, cek kesehatan singkat.', 'bg-mentari'],
                                ['07.45', 'Doa pagi & murojaah', 'Doa harian, asmaul husna, dan hafalan surat pendek.', 'bg-jambu'],
                                ['08.15', 'Bermain di sentra', 'Eksplorasi, seni, balok, dan main peran sesuai tema.', 'bg-langit'],
                                ['09.30', 'Makan bekal bersama', 'Belajar adab makan dan berbagi dengan teman.', 'bg-mentari'],
                                ['10.30', 'Cerita & doa pulang', 'Refleksi kegiatan hari ini, lalu pulang bersama wali.', 'bg-brand-200'],
                            ] as [$time, $title, $desc, $dot])
                                <li class="flex gap-4">
                                    <span class="w-12 shrink-0 pt-0.5 font-display text-sm font-semibold text-brand-100">{{ $time }}</span>
                                    <span class="relative mt-2 size-3 shrink-0 rounded-full {{ $dot }} ring-4 ring-white/15"></span>
                                    <span>
                                        <span class="block font-semibold">{{ $title }}</span>
                                        <span class="block text-sm text-brand-100/75">{{ $desc }}</span>
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </div>

                {{-- Pelangi pastel --}}
                <svg class="pointer-events-none absolute -right-3 -bottom-9 w-28 sm:-right-6" viewBox="0 0 120 64" fill="none" stroke-width="8" stroke-linecap="round" aria-hidden="true">
                    <path d="M12 60a48 48 0 0 1 96 0" stroke="#f6b7c8"/>
                    <path d="M24 60a36 36 0 0 1 72 0" stroke="#fbdd8f"/>
                    <path d="M36 60a24 24 0 0 1 48 0" stroke="#b5d8f1"/>
                </svg>

                @if ($period)
                    <a href="{{ route('ppdb.info') }}" class="absolute -bottom-8 -left-4 flex items-center gap-4 rounded-3xl bg-white p-4 pr-6 shadow-xl shadow-tinta/10 ring-1 ring-brand-100 transition hover:-translate-y-0.5 sm:-left-10">
                        <span class="flex size-12 items-center justify-center rounded-2xl bg-mentari text-tinta"><x-icon name="ticket" class="size-6" /></span>
                        <span>
                            <span class="block text-sm font-semibold text-tinta">PPDB {{ $period->academic_year }} dibuka</span>
                            <span class="block text-xs text-slate-500">Sisa kuota {{ $period->remaining_quota }} anak · s.d. {{ tanggal($period->end_date, 'd M Y') }}</span>
                        </span>
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- PROGRAM --}}
    <section class="border-y border-dashed border-brand-200/70 bg-[#f8f3ee] py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-sm font-bold tracking-wide text-amber-700 uppercase">Program belajar</p>
                <h2 class="mt-2 font-display text-3xl font-semibold text-brand-900 sm:text-4xl">Belajar lewat bermain, sesuai usia</h2>
                <p class="mt-3 text-slate-600">Setiap kelompok dirancang mengikuti tahap perkembangan anak — tanpa paksaan calistung, tanpa peringkat antaranak.</p>
            </div>
            <div class="mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-4">
                @php $tones = ['bg-mentari-soft text-amber-700', 'bg-langit-soft text-sky-700', 'bg-brand-100 text-brand-700', 'bg-jambu-soft text-rose-700']; $icons = ['blocks', 'shapes', 'pencil-ruler', 'moon-star']; @endphp
                @foreach ($programs as $i => $program)
                    @php
                        preg_match('/^(Usia\s[^.]+)\.\s*/u', $program['description'], $ageMatch);
                        $ageBadge = $ageMatch[1] ?? 'Semua kelompok';
                        $programText = isset($ageMatch[0]) ? substr($program['description'], strlen($ageMatch[0])) : $program['description'];
                    @endphp
                    <article class="group relative flex flex-col rounded-[1.75rem] bg-white p-6 ring-1 ring-brand-100 transition hover:-translate-y-1 hover:shadow-[0_10px_28px_rgba(42,30,24,0.08)]">
                        <div class="flex items-start justify-between gap-3">
                            <span class="flex size-12 items-center justify-center rounded-2xl {{ $tones[$i % 4] }}"><x-icon :name="$icons[$i % 4]" class="size-6" /></span>
                            <a href="{{ route('programs') }}" class="flex size-9 items-center justify-center rounded-full bg-mentari-soft text-amber-700 transition group-hover:bg-mentari group-hover:text-tinta" aria-label="Selengkapnya tentang {{ $program['name'] }}">
                                <x-icon name="arrow-up-right" class="size-4" />
                            </a>
                        </div>
                        <h3 class="mt-5 font-display text-xl font-semibold text-tinta">{{ $program['name'] }}</h3>
                        <p class="mt-2 flex-1 text-sm leading-relaxed text-slate-600">{{ $programText }}</p>
                        <span class="mt-5 inline-flex w-fit items-center gap-1.5 rounded-full bg-[#f8f3ee] px-3 py-1 text-xs font-semibold text-brand-700"><x-icon name="baby" class="size-3.5" /> {{ $ageBadge }}</span>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- PORTAL ORANG TUA --}}
    <section class="py-20">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <p class="text-sm font-bold tracking-wide text-amber-700 uppercase">Portal orang tua</p>
                <h2 class="mt-2 font-display text-3xl font-semibold text-brand-900 sm:text-4xl">Ayah dan Bunda bisa ikut memantau dari rumah</h2>
                <p class="mt-4 text-slate-600">Setiap wali mendapat akun Portal Orang Tua. Satu akun bisa terhubung ke beberapa anak sekaligus.</p>
                <ul class="mt-8 grid gap-4 sm:grid-cols-2">
                    @foreach ([
                        ['calendar-check', 'Kehadiran harian', 'dan pengajuan izin/sakit online'],
                        ['camera', 'Kegiatan & foto', 'yang dicatat guru setiap hari'],
                        ['sprout', 'Perkembangan anak', 'dan laporan semester resmi'],
                        ['wallet', 'Tagihan & kuitansi', 'unggah bukti transfer dari ponsel'],
                    ] as [$icon, $title, $text])
                        <li class="flex gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><x-icon :name="$icon" class="size-5" /></span>
                            <span><span class="block font-semibold text-tinta">{{ $title }}</span><span class="text-sm text-slate-500">{{ $text }}</span></span>
                        </li>
                    @endforeach
                </ul>
            </div>
            {{-- Mockup ringkas buku penghubung --}}
            <div class="relative rounded-[2rem] bg-[#f8f3ee] p-6 sm:p-8">
                <svg class="pointer-events-none absolute -top-5 -right-3 w-20 text-mentari" viewBox="0 0 90 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true">
                    <path d="M3 12q7.5-14 15 0t15 0 15 0 15 0 15 0 9 0"/>
                </svg>
                <div class="mx-auto max-w-sm rounded-[1.75rem] bg-white p-5 shadow-xl shadow-brand-900/5 ring-1 ring-brand-100">
                    <div class="flex items-center gap-3">
                        <x-avatar name="Aisyah Humaira" size="size-11" />
                        <div><p class="font-semibold">Aisyah · Kelompok B</p><p class="text-xs text-slate-500">Buku penghubung hari ini</p></div>
                    </div>
                    <div class="mt-5 grid grid-cols-3 gap-2 text-center text-xs">
                        <div class="rounded-2xl bg-mentari-soft p-3"><x-icon name="smile" class="mx-auto size-6 text-amber-600" /><p class="mt-1.5 font-semibold text-amber-900">Ceria</p></div>
                        <div class="rounded-2xl bg-brand-50 p-3"><x-icon name="utensils" class="mx-auto size-6 text-brand-600" /><p class="mt-1.5 font-semibold text-brand-800">Bekal habis</p></div>
                        <div class="rounded-2xl bg-langit-soft p-3"><x-icon name="droplets" class="mx-auto size-6 text-langit" /><p class="mt-1.5 font-semibold text-sky-900">Minum cukup</p></div>
                    </div>
                    <p class="mt-5 rounded-2xl bg-slate-50 p-4 text-sm leading-relaxed text-slate-600">Hari ini Aisyah berani bercerita di depan teman-teman tentang kucing peliharaannya. MasyaAllah!</p>
                    <p class="mt-3 text-right text-xs text-slate-400">Bu Nur Hidayah, 10.45</p>
                </div>
            </div>
        </div>
    </section>

    {{-- BERITA & AGENDA --}}
    <section class="border-t border-dashed border-brand-200/70 py-20">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-[2fr_1fr] lg:px-8">
            <div>
                <div class="flex items-end justify-between gap-4">
                    <h2 class="font-display text-3xl font-semibold text-brand-900">Kabar sekolah</h2>
                    <a href="{{ route('news.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:underline">Semua berita <x-icon name="arrow-up-right" class="size-4" /></a>
                </div>
                <div class="mt-8 grid gap-6 sm:grid-cols-3">
                    @forelse ($posts as $post)
                        @include('public.partials.post-card', ['post' => $post])
                    @empty
                        <p class="text-slate-500 sm:col-span-3">Belum ada berita.</p>
                    @endforelse
                </div>
            </div>
            <aside>
                <div class="flex items-end justify-between gap-4">
                    <h2 class="font-display text-3xl font-semibold text-brand-900">Agenda</h2>
                    <a href="{{ route('agenda') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:underline">Kalender <x-icon name="arrow-up-right" class="size-4" /></a>
                </div>
                <ul class="mt-8 space-y-3">
                    @forelse ($events as $event)
                        <li class="flex gap-4 rounded-2xl bg-white p-3 ring-1 ring-brand-100">
                            <span class="flex w-14 shrink-0 flex-col items-center justify-center rounded-xl bg-mentari-soft py-2 text-brand-800">
                                <span class="font-display text-xl leading-none font-semibold">{{ $event->start_at->format('d') }}</span>
                                <span class="text-xs">{{ $event->start_at->translatedFormat('M') }}</span>
                            </span>
                            <span class="min-w-0">
                                <span class="block font-semibold text-tinta">{{ $event->title }}</span>
                                <span class="block text-sm text-slate-500">{{ $event->is_holiday ? 'Libur' : $event->start_at->format('H.i').' WIB' }}{{ $event->location ? ' · '.$event->location : '' }}</span>
                            </span>
                        </li>
                    @empty
                        <li class="text-slate-500">Belum ada agenda terdekat.</li>
                    @endforelse
                </ul>
            </aside>
        </div>
    </section>

    {{-- TESTIMONI --}}
    @if ($testimonials->isNotEmpty())
        <section class="bg-[#f8f3ee] py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="text-sm font-bold tracking-wide text-amber-700 uppercase">Testimoni</p>
                <h2 class="mt-2 font-display text-3xl font-semibold text-brand-900">Kata Ayah & Bunda</h2>
                <div class="mt-10 grid gap-6 md:grid-cols-3">
                    @foreach ($testimonials as $t)
                        <figure class="flex flex-col rounded-[1.75rem] bg-white p-6 shadow-[0_10px_28px_rgba(42,30,24,0.06)] ring-1 ring-brand-100">
                            <div class="flex items-center justify-between">
                                <span class="flex gap-0.5 text-mentari" aria-label="5 bintang">
                                    @for ($s = 0; $s < 5; $s++)<x-icon name="star" class="size-4 fill-current" />@endfor
                                </span>
                                <x-icon name="quote" class="size-6 text-brand-200" />
                            </div>
                            <blockquote class="mt-4 flex-1 leading-relaxed text-slate-700">“{{ $t->content }}”</blockquote>
                            <figcaption class="mt-5 flex items-center gap-3 border-t border-dashed border-brand-100 pt-4">
                                <x-avatar :name="$t->name" />
                                <span><span class="block font-semibold text-tinta">{{ $t->name }}</span><span class="text-sm text-slate-500">{{ $t->relation }}</span></span>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @include('public.partials.cta')
</x-layouts.public>
