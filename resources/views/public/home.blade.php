<x-layouts.public>
    {{-- HERO: sehari di Nurul Salam --}}
    <section class="relative overflow-hidden">
        <div class="pointer-events-none absolute -top-24 -right-40 size-[38rem] rounded-full bg-brand-50"></div>
        <div class="pointer-events-none absolute top-0 right-0 hidden h-full w-1/2 bg-kawung opacity-[0.07] lg:block"></div>

        <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-4 pt-14 pb-20 sm:px-6 lg:grid-cols-[1.1fr_1fr] lg:px-8 lg:pt-20 lg:pb-28">
            <div class="animate-rise">
                <p class="inline-flex items-center gap-2 rounded-full bg-mentari-soft px-3 py-1 text-sm font-semibold text-amber-800">
                    <span class="size-2 rounded-full bg-mentari"></span> {{ setting('level') }}
                </p>
                <h1 class="mt-6 font-display text-[2.75rem] leading-[1.02] font-semibold text-brand-900 sm:text-6xl lg:text-[4.5rem]">
                    {{ setting('hero_title') }}
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-slate-600">{{ setting('hero_subtitle') }}</p>
                <div class="mt-9 flex flex-wrap gap-3">
                    <a href="{{ route('ppdb.info') }}" class="btn btn-primary rounded-full px-6 py-3.5 text-base">Daftarkan Ananda</a>
                    <a href="{{ route('programs') }}" class="btn btn-secondary rounded-full px-6 py-3.5 text-base">Lihat program belajar</a>
                </div>
                <dl class="mt-12 flex flex-wrap gap-x-10 gap-y-4">
                    <div><dt class="text-sm text-slate-500">Peserta didik aktif</dt><dd class="font-display text-3xl font-semibold text-brand-800">{{ $stats['students'] }}</dd></div>
                    <div><dt class="text-sm text-slate-500">Pendidik</dt><dd class="font-display text-3xl font-semibold text-brand-800">{{ $stats['teachers'] }}</dd></div>
                    <div><dt class="text-sm text-slate-500">Kelompok belajar</dt><dd class="font-display text-3xl font-semibold text-brand-800">{{ $stats['groups'] }}</dd></div>
                </dl>
            </div>

            {{-- Jadwal sehari: konten paling khas sebuah PAUD --}}
            <div class="relative animate-rise [animation-delay:150ms]">
                <div class="relative rounded-[2.5rem_2.5rem_2.5rem_1rem] bg-brand-700 p-7 pb-16 text-white shadow-2xl shadow-brand-900/20 sm:p-9 sm:pb-20">
                    <div class="pointer-events-none absolute inset-0 rounded-[inherit] bg-kawung-light opacity-50"></div>
                    <div class="relative">
                        <p class="font-display text-2xl font-semibold">Sehari di Nurul Salam</p>
                        <p class="mt-1 text-sm text-brand-100/80">{{ setting('opening_hours') }}</p>
                        <ol class="mt-7 space-y-5">
                            @foreach ([
                                ['07.30', 'Penyambutan & salam', 'Guru menyambut anak di gerbang, cek kesehatan singkat.', 'bg-mentari'],
                                ['07.45', 'Doa pagi & murojaah', 'Doa harian, asmaul husna, dan hafalan surat pendek.', 'bg-jambu'],
                                ['08.15', 'Bermain di sentra', 'Eksplorasi, seni, balok, dan main peran sesuai tema.', 'bg-langit'],
                                ['09.30', 'Makan bekal bersama', 'Belajar adab makan dan berbagi dengan teman.', 'bg-mentari'],
                                ['10.30', 'Cerita & doa pulang', 'Refleksi kegiatan hari ini, lalu pulang bersama wali.', 'bg-brand-300'],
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

                @if ($period)
                    <a href="{{ route('ppdb.info') }}" class="absolute -bottom-8 -left-4 flex items-center gap-4 rounded-3xl bg-white p-4 pr-6 shadow-xl shadow-tinta/10 ring-1 ring-slate-100 transition hover:-translate-y-0.5 sm:-left-10">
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
    <section class="bg-kabut py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <h2 class="font-display text-3xl font-semibold text-brand-900 sm:text-4xl">Belajar lewat bermain, sesuai usia</h2>
                <p class="mt-3 text-slate-600">Setiap kelompok dirancang mengikuti tahap perkembangan anak — tanpa paksaan calistung, tanpa peringkat antaranak.</p>
            </div>
            <div class="mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-4">
                @php $tones = ['bg-mentari-soft text-amber-800', 'bg-langit-soft text-sky-800', 'bg-brand-100 text-brand-800', 'bg-jambu-soft text-rose-800']; $icons = ['blocks', 'shapes', 'pencil-ruler', 'moon-star']; @endphp
                @foreach ($programs as $i => $program)
                    <article class="rounded-[1.75rem] bg-white p-6 ring-1 ring-slate-100">
                        <span class="flex size-12 items-center justify-center rounded-2xl {{ $tones[$i % 4] }}"><x-icon :name="$icons[$i % 4]" class="size-6" /></span>
                        <h3 class="mt-5 font-display text-xl font-semibold text-tinta">{{ $program['name'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $program['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- PORTAL ORANG TUA --}}
    <section class="py-20">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <h2 class="font-display text-3xl font-semibold text-brand-900 sm:text-4xl">Ayah dan Bunda bisa ikut memantau dari rumah</h2>
                <p class="mt-4 text-slate-600">Setiap wali mendapat akun Portal Orang Tua. Satu akun bisa terhubung ke beberapa anak sekaligus.</p>
                <ul class="mt-8 grid gap-4 sm:grid-cols-2">
                    @foreach ([
                        ['calendar-check', 'Kehadiran harian', 'dan pengajuan izin/sakit online'],
                        ['palette', 'Kegiatan & foto', 'yang dicatat guru setiap hari'],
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
            <div class="rounded-[2rem] bg-kabut p-6 sm:p-8">
                <div class="mx-auto max-w-sm rounded-[1.75rem] bg-white p-5 shadow-xl shadow-brand-900/5 ring-1 ring-slate-100">
                    <div class="flex items-center gap-3">
                        <x-avatar name="Aisyah Humaira" size="size-11" />
                        <div><p class="font-semibold">Aisyah · Kelompok B</p><p class="text-xs text-slate-500">Buku penghubung hari ini</p></div>
                    </div>
                    <div class="mt-5 grid grid-cols-3 gap-2 text-center text-xs">
                        <div class="rounded-2xl bg-mentari-soft p-3"><p class="text-lg">😊</p><p class="mt-1 font-semibold text-amber-900">Ceria</p></div>
                        <div class="rounded-2xl bg-brand-50 p-3"><p class="text-lg">🍱</p><p class="mt-1 font-semibold text-brand-800">Bekal habis</p></div>
                        <div class="rounded-2xl bg-langit-soft p-3"><p class="text-lg">💧</p><p class="mt-1 font-semibold text-sky-900">Minum cukup</p></div>
                    </div>
                    <p class="mt-5 rounded-2xl bg-slate-50 p-4 text-sm leading-relaxed text-slate-600">Hari ini Aisyah berani bercerita di depan teman-teman tentang kucing peliharaannya. MasyaAllah!</p>
                    <p class="mt-3 text-right text-xs text-slate-400">Bu Nur Hidayah, 10.45</p>
                </div>
            </div>
        </div>
    </section>

    {{-- BERITA & AGENDA --}}
    <section class="border-t border-slate-100 py-20">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-[2fr_1fr] lg:px-8">
            <div>
                <div class="flex items-end justify-between gap-4">
                    <h2 class="font-display text-3xl font-semibold text-brand-900">Kabar sekolah</h2>
                    <a href="{{ route('news.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">Semua berita</a>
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
                    <a href="{{ route('agenda') }}" class="text-sm font-semibold text-brand-700 hover:underline">Kalender</a>
                </div>
                <ul class="mt-8 space-y-3">
                    @forelse ($events as $event)
                        <li class="flex gap-4 rounded-2xl p-3 ring-1 ring-slate-100">
                            <span class="flex w-14 shrink-0 flex-col items-center justify-center rounded-xl bg-brand-50 py-2 text-brand-800">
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
        <section class="bg-brand-800 py-20 text-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 class="font-display text-3xl font-semibold">Kata Ayah & Bunda</h2>
                <div class="mt-10 grid gap-6 md:grid-cols-3">
                    @foreach ($testimonials as $t)
                        <figure class="rounded-[1.75rem_1.75rem_1.75rem_0.5rem] bg-white/8 p-6 ring-1 ring-white/10">
                            <blockquote class="leading-relaxed text-brand-50">“{{ $t->content }}”</blockquote>
                            <figcaption class="mt-5 flex items-center gap-3">
                                <x-avatar :name="$t->name" />
                                <span><span class="block font-semibold">{{ $t->name }}</span><span class="text-sm text-brand-200">{{ $t->relation }}</span></span>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @include('public.partials.cta')
</x-layouts.public>
