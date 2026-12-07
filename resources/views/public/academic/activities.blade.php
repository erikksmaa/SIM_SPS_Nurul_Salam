{{-- Akademik › Kegiatan anak: katalog kegiatan rutin per frekuensi (terpisah dari jurnal guru yang privat). --}}
@php $tones = ['kuning', 'biru', 'hijau', 'jambu', 'krem', 'coklat']; @endphp
<x-layouts.public title="Kegiatan anak" description="Rutinitas harian hingga acara tahunan yang dirancang agar anak belajar sambil bermain.">
    <x-site.page-hero title="Kegiatan anak" lead="Rutinitas harian hingga acara tahunan yang dirancang agar anak belajar sambil bermain." :breadcrumbs="['Akademik' => null]" />

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8 lg:py-14">
        <x-site.tabs-pill label="Frekuensi kegiatan" :items="collect(\App\Models\SchoolProgram::FREQUENCIES)->map(fn ($item, $key) => [
            'label' => $item[0],
            'href' => route('site.activities', ['frekuensi' => $key]),
            'active' => $frequency === $key,
        ])->values()->all()" />

        @if ($programs->isEmpty())
            <x-site.empty class="mt-8" icon="palette" title="Belum ada kegiatan di kategori ini" text="Kegiatan rutin sekolah akan tampil di sini." />
        @else
            <div class="mt-5 grid grid-cols-2 gap-3 sm:gap-5 sm:mt-8 lg:grid-cols-3">
                @foreach ($programs as $program)
                    <x-site.card class="flex flex-col overflow-hidden">
                        @if ($program->photo)
                            <img src="{{ $program->photo_thumb_url }}" alt="{{ $program->title }}" class="aspect-[16/10] w-full object-cover" loading="lazy">
                        @else
                            <x-site.illustration :icon="\App\Models\SchoolProgram::FREQUENCIES[$program->frequency][1]" :tone="$tones[$loop->index % count($tones)]" class="aspect-[16/10] w-full" />
                        @endif
                        <div class="flex-1 p-3 sm:p-5">
                            <p class="text-sm font-semibold text-brand-700">{{ \App\Models\SchoolProgram::FREQUENCIES[$program->frequency][0] }}</p>
                            <h2 class="mt-1 font-display text-[0.9375rem] leading-snug font-bold text-tinta sm:text-xl">{{ $program->title }}</h2>
                            @if ($program->description)<p class="mt-2 text-slate-600">{{ $program->description }}</p>@endif
                        </div>
                    </x-site.card>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.public>
