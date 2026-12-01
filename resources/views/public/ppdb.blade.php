<x-layouts.public title="PPDB Online">
    <x-site.page-hero title="Penerimaan Peserta Didik Baru" :lead="$period ? $period->description : 'Informasi pendaftaran akan diumumkan di halaman ini.'" />

    <section class="py-16">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-[1.4fr_1fr] lg:px-8">
            <div>
                <h2 class="font-display text-2xl font-semibold text-brand-900">Alur pendaftaran</h2>
                <ol class="relative mt-6 space-y-5 before:absolute before:top-3 before:bottom-3 before:left-5 before:border-l-2 before:border-dashed before:border-brand-200">
                    @foreach ([
                        ['Isi formulir online', 'Lengkapi data anak dan orang tua, lalu unggah dokumen persyaratan.'],
                        ['Verifikasi dokumen oleh TU', 'Jika ada dokumen yang kurang jelas, Anda akan diminta memperbaikinya.'],
                        ['Observasi / wawancara', 'Pertemuan singkat untuk mengenal Ananda dan keluarga.'],
                        ['Pengumuman hasil', 'Pantau status dengan nomor pendaftaran dan kode akses Anda.'],
                        ['Daftar ulang', 'Lunasi biaya daftar ulang, lalu akun Portal Orang Tua diaktifkan.'],
                    ] as $i => [$title, $text])
                        <li class="relative flex gap-4">
                            <span @class(['flex size-10 shrink-0 items-center justify-center rounded-2xl font-display text-lg font-semibold ring-4 ring-cream', 'bg-mentari text-tinta' => $i === 0, 'bg-brand-700 text-white' => $i > 0])>{{ $i + 1 }}</span>
                            <span class="flex-1 rounded-2xl bg-white p-4 ring-1 ring-brand-100"><span class="block font-semibold text-tinta">{{ $title }}</span><span class="text-slate-600">{{ $text }}</span></span>
                        </li>
                    @endforeach
                </ol>

                @if ($period?->requirements)
                    <h2 class="mt-14 font-display text-2xl font-semibold text-brand-900">Persyaratan</h2>
                    <ul class="mt-5 space-y-3">
                        @foreach (array_filter(explode("\n", $period->requirements)) as $req)
                            <li class="flex gap-3 text-slate-700"><span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-mentari-soft text-amber-700"><x-icon name="file-check" class="size-4" /></span> <span class="pt-0.5">{{ $req }}</span></li>
                        @endforeach
                    </ul>
                @endif

                <h2 class="mt-14 font-display text-2xl font-semibold text-brand-900">Pertanyaan umum</h2>
                <div class="mt-5">@include('public.partials.faq-list', ['faqs' => $faqs])</div>
            </div>

            <aside class="lg:sticky lg:top-28 lg:self-start">
                @if ($period)
                    <div class="relative overflow-hidden rounded-[2.25rem] border-2 border-mentari bg-brand-700 p-7 text-white shadow-2xl shadow-brand-900/20">
                        <svg class="pointer-events-none absolute -top-16 -right-16 size-56 text-white/10" viewBox="0 0 200 200" fill="none" stroke="currentColor" aria-hidden="true">
                            <circle cx="100" cy="100" r="40" stroke-width="1.5"/>
                            <circle cx="100" cy="100" r="68" stroke-width="1.25" stroke-dasharray="4 6"/>
                            <circle cx="100" cy="100" r="96" stroke-width="1"/>
                        </svg>
                        <div class="relative">
                            <p class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-mentari ring-1 ring-white/15"><x-icon name="ticket" class="size-3.5" /> PPDB Online</p>
                            <p class="mt-3 text-sm text-brand-100">{{ $period->wave }} · Tahun ajaran {{ $period->academic_year }}</p>
                            <p class="mt-2 font-display text-3xl font-semibold">{{ $period->is_open ? 'Pendaftaran dibuka' : 'Pendaftaran ditutup' }}</p>
                            <dl class="mt-6 space-y-3 border-t border-dashed border-white/20 pt-5 text-sm">
                                <div class="flex justify-between gap-4"><dt class="text-brand-100">Periode</dt><dd class="text-right font-semibold">{{ tanggal($period->start_date, 'd M') }} – {{ tanggal($period->end_date, 'd M Y') }}</dd></div>
                                <div class="flex justify-between gap-4"><dt class="text-brand-100">Sisa kuota</dt><dd class="font-semibold">{{ $period->remaining_quota }} dari {{ $period->quota }}</dd></div>
                                <div class="flex justify-between gap-4"><dt class="text-brand-100">Usia anak</dt><dd class="font-semibold">{{ intdiv($period->min_age_months, 12) }}–{{ round($period->max_age_months / 12, 1) }} tahun</dd></div>
                                <div class="flex justify-between gap-4"><dt class="text-brand-100">Biaya pendaftaran</dt><dd class="font-semibold">{{ rupiah($period->registration_fee) }}</dd></div>
                                <div class="flex justify-between gap-4"><dt class="text-brand-100">Biaya daftar ulang</dt><dd class="font-semibold">{{ rupiah($period->reenrollment_fee) }}</dd></div>
                            </dl>
                            @if ($period->is_open)
                                <a href="{{ route('ppdb.register') }}" class="btn mt-7 w-full rounded-xl bg-mentari py-3.5 text-base font-bold text-tinta hover:brightness-95">Daftar sekarang <x-icon name="arrow-up-right" class="size-5" /></a>
                            @endif
                        </div>
                    </div>
                @endif
                <a href="{{ route('ppdb.status') }}" class="mt-4 flex items-center justify-between gap-4 rounded-[1.5rem] bg-white p-5 ring-1 ring-brand-100 transition hover:ring-brand-300">
                    <span><span class="block font-semibold text-tinta">Sudah mendaftar?</span><span class="text-sm text-slate-500">Cek status pendaftaran Ananda</span></span>
                    <span class="flex size-9 items-center justify-center rounded-full bg-mentari-soft text-amber-700"><x-icon name="arrow-up-right" class="size-4" /></span>
                </a>
            </aside>
        </div>
    </section>
</x-layouts.public>
