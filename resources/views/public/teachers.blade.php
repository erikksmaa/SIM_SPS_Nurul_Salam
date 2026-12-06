{{-- Halaman Guru & staf: hanya profil publik (nama, jabatan, foto publik, bio, pendidikan, sertifikasi). --}}
@php $panels = ['bg-mentari-soft/70', 'bg-violet-50', 'bg-[#e9efe6]', 'bg-langit-soft/70', 'bg-jambu-soft/70']; @endphp
<x-layouts.public title="Guru & staf" description="Pendidik dan tenaga kependidikan yang setiap hari menemani Ananda bermain dan belajar.">
    <x-site.page-hero title="Guru & tenaga kependidikan" lead="Pendidik dan tenaga kependidikan yang setiap hari menemani Ananda bermain dan belajar." />

    <div class="mx-auto max-w-7xl space-y-20 px-4 py-14 sm:px-6 lg:px-8 lg:py-16">
        @foreach ($leaders as $leader)
            <section class="grid gap-8 rounded-[2rem] bg-mentari-soft/60 p-6 sm:p-8 md:grid-cols-[15rem_1fr] md:items-start">
                <div class="aspect-square w-full max-w-60 overflow-hidden rounded-3xl bg-white/60">
                    <x-site.person :name="$leader['name']" :photo="$leader['photo']" size="fill" shape="square" />
                </div>
                <div>
                    <x-site.badge color="kuning">{{ $leader['role'] }}</x-site.badge>
                    <h2 class="mt-3 font-display text-[1.75rem] leading-tight font-bold text-tinta sm:text-[2rem]">{{ $leader['name'] }}</h2>
                    @if ($leader['bio'])<p class="mt-3 max-w-3xl text-slate-700">{{ $leader['bio'] }}</p>@endif
                    @if ($leader['education'] || $leader['certifications'])
                        <div class="mt-6 grid gap-6 sm:grid-cols-2">
                            @if ($leader['education'])
                                <div>
                                    <h3 class="font-semibold text-tinta">Riwayat pendidikan</h3>
                                    <ul class="mt-2 space-y-1 text-slate-600">@foreach ($leader['education'] as $item)<li>{{ $item }}</li>@endforeach</ul>
                                </div>
                            @endif
                            @if ($leader['certifications'])
                                <div>
                                    <h3 class="font-semibold text-tinta">Sertifikasi & pelatihan</h3>
                                    <ul class="mt-2 space-y-1 text-slate-600">@foreach ($leader['certifications'] as $item)<li>{{ $item }}</li>@endforeach</ul>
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
                <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($teachers as $teacher)
                        <x-site.card class="flex flex-col overflow-hidden">
                            <div class="relative aspect-[4/3] overflow-hidden {{ $panels[$loop->index % count($panels)] }}">
                                <span class="absolute -top-8 -right-8 size-32 rounded-full bg-white/40" aria-hidden="true"></span>
                                @if ($teacher['photo'])
                                    <img src="{{ $teacher['photo'] }}" alt="{{ $teacher['name'] }}" class="relative size-full object-cover" loading="lazy">
                                @else
                                    <div class="relative flex size-full items-center justify-center"><x-site.person :name="$teacher['name']" size="xl" /></div>
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col p-5">
                                <h3 class="font-display text-xl font-bold text-tinta">{{ $teacher['name'] }}</h3>
                                <p class="mt-0.5 text-slate-600">{{ $teacher['role'] }}</p>
                                @if ($teacher['bio'])<p class="mt-3 line-clamp-3 text-sm text-slate-600">{{ $teacher['bio'] }}</p>@endif
                                <div class="mt-4 flex flex-wrap gap-2">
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
                <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($supportStaff as $person)
                        <div class="flex items-center gap-4 rounded-3xl bg-krem p-4">
                            <x-site.person :name="$person['name']" :photo="$person['photo']" size="md" />
                            <div class="min-w-0">
                                <p class="font-semibold text-tinta">{{ $person['name'] }}</p>
                                <p class="text-sm text-slate-600">{{ $person['role'] }}</p>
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
