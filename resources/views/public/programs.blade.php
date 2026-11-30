<x-layouts.public title="Program Pendidikan">
    @include('public.partials.page-hero', ['heading' => 'Program pendidikan', 'lead' => 'Kurikulum PAUD yang menyeimbangkan enam aspek perkembangan anak, diperkaya pembiasaan nilai-nilai Islami.'])

    <section class="py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-6 md:grid-cols-2">
                @foreach ($programs as $program)
                    <article class="rounded-[2rem] p-7 ring-1 ring-slate-100">
                        <h2 class="font-display text-2xl font-semibold text-brand-800">{{ $program['name'] }}</h2>
                        <p class="mt-3 leading-relaxed text-slate-600">{{ $program['description'] }}</p>
                    </article>
                @endforeach
            </div>

            <h2 class="mt-16 font-display text-2xl font-semibold text-brand-900">Kelompok belajar tahun ini</h2>
            <div class="mt-6 overflow-hidden rounded-[1.75rem] ring-1 ring-slate-100">
                <table class="table">
                    <thead><tr><th>Kelompok</th><th>Usia</th><th>Ruang</th><th>Daya tampung</th></tr></thead>
                    <tbody>
                        @foreach ($groups as $group)
                            <tr>
                                <td class="font-semibold text-tinta">{{ $group->name }}</td>
                                <td>{{ $group->age_range }}</td>
                                <td>{{ $group->room ?? '-' }}</td>
                                <td>{{ $group->capacity }} anak</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <h2 class="mt-16 font-display text-2xl font-semibold text-brand-900">Enam aspek perkembangan</h2>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (\App\Models\DevelopmentAspect::ordered() as $aspect)
                    <div class="flex items-center gap-4 rounded-2xl bg-kabut p-5">
                        <span class="font-display text-lg font-semibold text-brand-600">{{ $aspect->code }}</span>
                        <span class="font-semibold text-tinta">{{ $aspect->name }}</span>
                    </div>
                @endforeach
            </div>

            <h2 class="mt-16 font-display text-2xl font-semibold text-brand-900">Fasilitas</h2>
            <ul class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($facilities as $facility)
                    <li class="flex items-center gap-3 text-slate-700"><x-icon name="circle-check" class="size-5 text-brand-500" /> {{ $facility }}</li>
                @endforeach
            </ul>
        </div>
    </section>

    @include('public.partials.cta')
</x-layouts.public>
