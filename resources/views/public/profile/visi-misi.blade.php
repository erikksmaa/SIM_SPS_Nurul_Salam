@php
    $missions = setting_list('mission');
    $goals = setting_list('goals');
    $values = array_values(array_filter(setting_list('values'), fn ($value) => is_array($value) && filled($value['title'] ?? null)));
    $cultures = setting_list('cultures');
    $letterColors = ['bg-brand-700 text-white', 'bg-mentari text-tinta', 'bg-jambu text-white', 'bg-langit text-white'];
@endphp
<div class="space-y-20">
    @if (filled(setting('vision')))
        <section class="mx-auto max-w-4xl text-center">
            <p class="font-semibold text-jambu">Visi</p>
            <blockquote class="mt-4 font-display text-[1.75rem] leading-snug font-bold text-tinta sm:text-4xl sm:leading-tight">“{{ setting('vision') }}”</blockquote>
        </section>
    @endif

    @if ($missions || $goals)
        <section class="grid gap-8 lg:grid-cols-2 lg:gap-10">
            @if ($missions)
                <div>
                    <x-site.section-title title="Misi" />
                    <ol class="mt-6 space-y-3">
                        @foreach ($missions as $mission)
                            <li class="flex items-start gap-4 rounded-2xl bg-krem p-4 sm:p-5">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-800 font-display font-bold text-white">{{ $loop->iteration }}</span>
                                <span class="pt-1 text-tinta">{{ $mission }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
            @if ($goals)
                <div>
                    <x-site.section-title title="Tujuan sekolah" />
                    <ul class="mt-6 space-y-3">
                        @foreach ($goals as $goal)
                            <li class="flex items-start gap-4 rounded-2xl bg-krem p-4 sm:p-5">
                                <x-icon name="circle-check" class="mt-0.5 size-6 text-brand-700" />
                                <span class="text-tinta">{{ $goal }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    @endif

    @if ($values)
        <section>
            <x-site.section-title title="Nilai-nilai sekolah" />
            <div class="mt-5 grid grid-cols-2 gap-3 sm:gap-5 sm:mt-6 lg:grid-cols-4">
                @foreach ($values as $value)
                    <x-site.card class="p-4 sm:p-6" :hover="false">
                        <span class="flex size-12 items-center justify-center rounded-xl font-display text-xl font-bold {{ $letterColors[$loop->index % count($letterColors)] }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($value['title'], 0, 1)) }}</span>
                        <h3 class="mt-3 font-display text-base font-bold text-tinta sm:mt-4 sm:text-xl">{{ $value['title'] }}</h3>
                        @if (filled($value['description'] ?? null))<p class="mt-1 text-sm text-slate-600 sm:text-base">{{ $value['description'] }}</p>@endif
                    </x-site.card>
                @endforeach
            </div>
        </section>
    @endif

    @if ($cultures || filled(setting('motto')))
        <section class="grid gap-10 lg:grid-cols-[1.6fr_1fr] lg:items-start">
            <div>
                @if ($cultures)
                    <x-site.section-title title="Budaya sekolah" />
                    <ul class="mt-6 grid gap-3 sm:grid-cols-2">
                        @foreach ($cultures as $culture)
                            <li class="flex items-start gap-3 rounded-2xl border border-krim bg-krim p-4">
                                <x-icon name="heart" class="mt-0.5 size-5 text-jambu" /> <span class="text-tinta">{{ $culture }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
            @if (filled(setting('motto')))
                <div class="rounded-3xl bg-brand-800 bg-titik p-8 text-white">
                    <p class="font-semibold text-mentari">Motto</p>
                    <p class="mt-3 font-display text-3xl leading-tight font-bold">{{ setting('motto') }}</p>
                </div>
            @endif
        </section>
    @endif

    @if (blank(setting('vision')) && ! $missions && ! $goals && ! $values && ! $cultures)
        <x-site.empty icon="target" title="Visi & misi belum diisi" text="Isi visi, misi, dan tujuan sekolah dari menu Website › Profil sekolah." />
    @endif
</div>
