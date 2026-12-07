{{-- Halaman Guru & staf: hanya profil publik (nama, jabatan, foto publik, bio, pendidikan, sertifikasi). --}}
@php $panels = ['bg-mentari-soft/70', 'bg-violet-50', 'bg-[#e9efe6]', 'bg-langit-soft/70', 'bg-jambu-soft/70']; @endphp
<x-layouts.public title="Guru & staf" description="Pendidik dan tenaga kependidikan yang setiap hari menemani Ananda bermain dan belajar.">
    <x-site.page-hero title="Guru & tenaga kependidikan" lead="Pendidik dan tenaga kependidikan yang setiap hari menemani Ananda bermain dan belajar." />

    <div class="mx-auto max-w-7xl space-y-10 px-4 sm:space-y-14 lg:space-y-16 py-8 sm:px-6 sm:py-12 lg:px-8 lg:py-14">
        @foreach ($leaders as $leader)
            <section class="grid grid-cols-[5.5rem_1fr] items-center gap-x-4 gap-y-3 rounded-[1.5rem] bg-mentari-soft/60 p-4 sm:grid-cols-[11rem_1fr] sm:items-start sm:gap-x-6 sm:rounded-[2rem] sm:p-6 md:grid-cols-[14rem_1fr] lg:p-8">
                <div class="aspect-square w-full overflow-hidden rounded-2xl bg-white/60 sm:row-span-2 sm:rounded-3xl">
                    <x-site.person :name="$leader['name']" :photo="$leader['photo']" size="fill" shape="square" />
                </div>
                <div>
                    <x-site.badge color="kuning">{{ $leader['role'] }}</x-site.badge>
                    <h2 class="mt-2 font-display text-xl leading-tight font-bold text-tinta sm:mt-3 sm:text-[1.75rem] lg:text-[2rem]">{{ $leader['name'] }}</h2>
                </div>
                <div class="col-span-2 sm:col-span-1 sm:col-start-2">
                    @if ($leader['bio'])<p class="max-w-3xl text-sm text-slate-700 sm:text-base">{{ $leader['bio'] }}</p>@endif
                    @if ($leader['education'] || $leader['certifications'])
                        <div class="mt-4 grid gap-4 text-sm sm:mt-5 sm:grid-cols-2 sm:gap-6 sm:text-base">
                            @if ($leader['education'])
                                <div>
                                    <h3 class="font-semibold text-tinta">Riwayat pendidikan</h3>
                                    <ul class="mt-1.5 space-y-1 text-slate-600">@foreach ($leader['education'] as $item)<li>{{ $item }}</li>@endforeach</ul>
                                </div>
                            @endif
                            @if ($leader['certifications'])
                                <div>
                                    <h3 class="font-semibold text-tinta">Sertifikasi & pelatihan</h3>
                                    <ul class="mt-1.5 space-y-1 text-slate-600">@foreach ($leader['certifications'] as $item)<li>{{ $item }}</li>@endforeach</ul>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </section>
        @endforeach

        @if ($teachers->isNotEmpty())
            <section>
                <x-site.section-title title="Guru" lead="Setiap guru mendampingi kelompok usia tertentu." />
                <div class="mt-5 grid grid-cols-2 gap-3 sm:mt-8 sm:gap-5 md:grid-cols-3 lg:grid-cols-4">
                    @foreach ($teachers as $teacher)
                        <x-site.card class="flex flex-col overflow-hidden">
                            <div class="relative aspect-square overflow-hidden sm:aspect-[4/3] {{ $panels[$loop->index % count($panels)] }}">
                                <span class="absolute -top-8 -right-8 size-32 rounded-full bg-white/40" aria-hidden="true"></span>
                                @if ($teacher['photo'])
                                    <img src="{{ $teacher['photo'] }}" alt="{{ $teacher['name'] }}" class="relative size-full object-cover" loading="lazy">
                                @else
                                    <div class="relative flex size-full items-center justify-center"><x-site.person :name="$teacher['name']" size="lg" /></div>
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col p-3 sm:p-5">
                                <h3 class="font-display text-[0.9375rem] leading-snug font-bold text-tinta sm:text-lg">{{ $teacher['name'] }}</h3>
                                <p class="mt-0.5 text-xs text-slate-600 sm:text-sm">{{ $teacher['role'] }}</p>
                                @if ($teacher['bio'])<p class="mt-2 line-clamp-2 text-xs text-slate-600 sm:mt-3 sm:line-clamp-3 sm:text-sm">{{ $teacher['bio'] }}</p>@endif
                                <div class="mt-3 flex flex-wrap gap-1.5 sm:mt-4 sm:gap-2">
                                    @if ($teacher['group'])<x-site.badge color="hijau">{{ $teacher['group'] }}</x-site.badge>@endif
                                    @if ($teacher['latest_education'])<x-site.badge color="abu">{{ $teacher['latest_education'] }}</x-site.badge>@endif
                                </div>
                            </div>
                        </x-site.card>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($supportStaff->isNotEmpty())
            <section>
                <x-site.section-title title="Tenaga kependidikan" lead="Administrasi, keuangan, dan layanan yang menjaga sekolah tetap berjalan." />
                <div class="mt-5 grid grid-cols-2 gap-3 sm:mt-8 sm:gap-4 lg:grid-cols-4">
                    @foreach ($supportStaff as $person)
                        <div class="flex items-center gap-3 rounded-2xl bg-krem p-3 sm:gap-4 sm:rounded-3xl sm:p-4">
                            <x-site.person :name="$person['name']" :photo="$person['photo']" size="sm" class="sm:size-14" />
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-tinta sm:text-base">{{ $person['name'] }}</p>
                                <p class="truncate text-xs text-slate-600 sm:text-sm">{{ $person['role'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($leaders->isEmpty() && $teachers->isEmpty() && $supportStaff->isEmpty())
            <x-site.empty icon="users" title="Data guru & staf belum tersedia" text="Profil pendidik akan tampil di sini." />
        @endif
    </div>
</x-layouts.public>
