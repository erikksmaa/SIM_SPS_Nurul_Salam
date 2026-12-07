@php
    $grade = setting('accreditation_grade');
    $identity = array_filter([
        'Nama sekolah' => setting('school_full_name'),
        'NPSN' => setting('npsn'),
        'Bentuk' => setting('level'),
        'Status' => setting('status'),
        'Yayasan' => setting('foundation'),
        'Tahun berdiri' => setting('founded_year'),
        'Akreditasi' => $grade ? trim($grade.' '.(setting('accreditation_predicate') ? '('.setting('accreditation_predicate').')' : '')) : null,
        'Kurikulum' => setting('curriculum'),
        'Izin operasional' => setting('operational_permit'),
        'Alamat' => setting('address'),
        'Telepon' => setting('phone'),
        'Email' => setting('email'),
    ]);
    $legalities = setting_list('legalities');
@endphp
<div class="grid gap-8 lg:grid-cols-[1.5fr_1fr] lg:gap-16">
    <div class="space-y-10 lg:space-y-14">
        <section>
            <x-site.section-title title="Sejarah berdirinya" />
            @if (filled(setting('history')))
                <div class="prose-sps mt-6">{!! \Illuminate\Support\Str::markdown((string) setting('history'), ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
            @else
                <p class="mt-6 text-slate-500">Sejarah sekolah belum ditulis.</p>
            @endif
        </section>

        @if ($legalities)
            <section>
                <x-site.section-title title="Legalitas sekolah" />
                <ul class="mt-6 space-y-3">
                    @foreach ($legalities as $legality)
                        <li class="flex items-start gap-3 rounded-2xl bg-krem px-5 py-4 text-tinta">
                            <x-icon name="shield-check" class="mt-0.5 size-5 text-brand-700" /> <span>{{ $legality }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($grade)
            <section>
                <x-site.section-title title="Akreditasi" />
                <div class="mt-6 flex items-center gap-5 rounded-3xl border border-mentari/60 bg-mentari-soft/50 p-5 sm:p-6">
                    <span class="flex size-20 shrink-0 items-center justify-center rounded-2xl bg-mentari font-display text-4xl font-bold text-tinta" aria-hidden="true">{{ mb_substr($grade, 0, 1) }}</span>
                    <div>
                        <p class="font-display text-xl font-bold text-tinta">Terakreditasi {{ $grade }}@if (setting('accreditation_predicate')) ({{ setting('accreditation_predicate') }})@endif</p>
                        <p class="mt-1 text-slate-600">{{ collect([setting('accreditation_body'), setting('accreditation_year') ? 'Tahun '.setting('accreditation_year') : null])->filter()->implode(' · ') }}</p>
                    </div>
                </div>
            </section>
        @endif

        @if (setting('maps_embed'))
            <section>
                <x-site.section-title title="Denah & lokasi" />
                <iframe src="{{ setting('maps_embed') }}" class="mt-6 aspect-[16/10] w-full rounded-3xl border border-krem-tua" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta lokasi sekolah"></iframe>
            </section>
        @endif
    </div>

    <aside>
        <div class="rounded-3xl border border-krim bg-krim p-6 lg:sticky lg:top-28">
            <h2 class="font-display text-xl font-bold text-tinta">Identitas sekolah</h2>
            <dl class="mt-4 divide-y divide-krem-tua">
                @foreach ($identity as $label => $value)
                    <div class="grid grid-cols-[6.5rem_minmax(0,1fr)] gap-3 py-3 text-[0.95rem] sm:grid-cols-[8.5rem_minmax(0,1fr)]">
                        <dt class="text-slate-500">{{ $label }}</dt>
                        <dd class="break-words text-tinta">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </aside>
</div>
