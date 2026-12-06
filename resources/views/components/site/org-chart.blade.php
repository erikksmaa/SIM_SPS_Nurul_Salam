{{--
    Bagan organisasi bertingkat dengan garis penghubung antar-tingkat. Di HP kartu menumpuk dua kolom.
    Tingkat pertama (pimpinan) diberi bingkai kuning.

    Pemakaian:
    <x-site.org-chart :levels="[
        ['label' => 'Pimpinan', 'people' => [['name' => '...', 'role' => 'Kepala Sekolah', 'photo' => null]]],
        ['label' => 'Pendidik', 'people' => [...]],
        ['label' => 'Tenaga kependidikan', 'people' => [...]],
    ]" />
--}}
@props(['levels'])
<div {{ $attributes->class(['flex flex-col items-center']) }}>
    @foreach ($levels as $index => $level)
        @if ($index > 0)
            <span class="h-10 w-0.5 bg-krem-tua" aria-hidden="true"></span>
        @endif
        <section class="w-full" aria-label="{{ $level['label'] }}">
            <h3 class="mb-4 text-center font-semibold text-slate-600">{{ $level['label'] }}</h3>
            <ul class="mx-auto flex max-w-5xl flex-wrap justify-center gap-4">
                @foreach ($level['people'] as $person)
                    <li @class([
                        'flex w-[calc(50%-0.5rem)] flex-col items-center rounded-3xl bg-white p-4 text-center sm:w-44 sm:p-5',
                        'border-2 border-mentari' => $index === 0,
                        'border border-krem-tua' => $index > 0,
                    ])>
                        <x-site.person :name="$person['name']" :photo="$person['photo'] ?? null" size="lg" />
                        <span class="mt-3 font-semibold text-tinta">{{ $person['name'] }}</span>
                        <span class="mt-0.5 text-sm text-slate-500">{{ $person['role'] }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
