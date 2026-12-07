{{-- Akademik › Pembelajaran per kelas: kartu per kelompok belajar, menuju halaman materi kelas. --}}
@php $panels = ['bg-mentari text-white', 'bg-brand-700 text-white', 'bg-langit text-white', 'bg-jambu text-white']; @endphp
<x-layouts.public title="Pembelajaran per kelas" description="Setiap kelas memiliki halaman berisi ATP, modul ajar, RPP, media, dan video pembelajaran per semester.">
    <x-site.page-hero title="Pembelajaran per kelas" lead="Setiap kelas memiliki halaman sendiri berisi ATP, modul ajar, RPP, media, dan video pembelajaran per semester." :breadcrumbs="['Akademik' => null]" />

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8 lg:py-14">
        @if ($groups->isEmpty())
            <x-site.empty icon="book-open" title="Belum ada kelas aktif" />
        @else
            <div class="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-3">
                @foreach ($groups as $group)
                    <a href="{{ route('site.learning.show', $group) }}" class="group block">
                        <x-site.card as="div" class="h-full overflow-hidden">
                            <div class="relative flex h-24 items-end overflow-hidden p-3 sm:h-36 sm:p-5 {{ $panels[$loop->index % count($panels)] }}">
                                <span class="absolute -top-10 -right-10 size-36 rounded-full bg-white/10" aria-hidden="true"></span>
                                <span class="relative font-display text-6xl leading-none font-bold">{{ $group->short_code }}</span>
                            </div>
                            <div class="p-3 sm:p-5">
                                <h2 class="font-display text-base font-bold sm:text-xl text-tinta group-hover:text-brand-700">{{ $group->name }}</h2>
                                <p class="mt-0.5 text-slate-500">Usia {{ $group->age_range }}@if ($year) · Tahun ajaran {{ $year->name ?? $year->label }}@endif</p>
                                @if ($group->public_description)<p class="mt-3 text-slate-700">{{ $group->public_description }}</p>@endif
                                <ul class="mt-4 space-y-2 text-slate-600">
                                    @if ($group->homeroomTeacher)<li class="flex items-center gap-2"><x-icon name="user-round" class="size-4" /> Wali kelas: {{ $group->homeroomTeacher->name }}</li>@endif
                                    <li class="flex items-center gap-2"><x-icon name="smile" class="size-4" /> {{ $group->students_count }} peserta didik</li>
                                    <li class="flex items-center gap-2"><x-icon name="book-open" class="size-4" /> {{ $group->materials_count }} materi pembelajaran</li>
                                </ul>
                            </div>
                        </x-site.card>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.public>
