{{-- Halaman materi per kelas: semester, filter jenis, pratinjau PDF (modal) dan video YouTube. Hanya materi berlabel publik. --}}
<x-layouts.public :title="'Pembelajaran '.$group->name" :description="'Materi pembelajaran '.$group->name.' per semester.'">
    <x-site.page-hero :title="$group->name" :lead="'Usia '.$group->age_range.($year ? ' · Tahun ajaran '.$year->name : '').($group->homeroomTeacher ? ' · Wali kelas: '.$group->homeroomTeacher->name : '')"
                      :breadcrumbs="['Akademik' => null, 'Pembelajaran' => route('site.learning')]">
        <x-site.tabs-pill fade="from-kertas" label="Semester" :items="$semesters->map(fn ($s) => ['label' => 'Semester '.$s, 'href' => route('site.learning.show', [$group, 'semester' => $s]), 'active' => $s === $semester])->all()" />
    </x-site.page-hero>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8 lg:py-14" x-data="{ preview: null }" x-on:keydown.escape.window="preview = null">
        <div class="flex gap-2 overflow-x-auto pb-1">
            <x-site.chip-filter label="Semua" :href="route('site.learning.show', [$group, 'semester' => $semester])" :active="! $type" :count="$typeCounts->sum()" />
            @foreach (\App\Models\LearningMaterial::TYPES as $key => [$label])
                <x-site.chip-filter :label="$label" :href="route('site.learning.show', [$group, 'semester' => $semester, 'jenis' => $key])" :active="$type === $key" :count="$typeCounts[$key] ?? 0" />
            @endforeach
        </div>

        @if ($materials->isEmpty())
            <x-site.empty class="mt-8" icon="book-open" title="Belum ada materi publik" text="Materi pembelajaran yang dibagikan sekolah akan tampil di sini." />
        @else
            <div class="mt-8 space-y-4">
                @foreach ($materials as $material)
                    @php [$typeLabel, $typeIcon] = \App\Models\LearningMaterial::TYPES[$material->type] ?? ['Materi', 'file-text']; @endphp
                    <x-site.card as="article" class="p-5" :hover="false">
                        <div class="flex items-start gap-4">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-krem text-brand-700 ring-1 ring-krem-tua"><x-icon :name="$typeIcon" class="size-6" /></span>
                            <div class="min-w-0 flex-1">
                                <x-site.badge color="kuning">{{ $typeLabel }}</x-site.badge>
                                <h2 class="mt-2 font-display text-xl font-bold text-tinta">{{ $material->title }}</h2>
                                @if ($material->description)<p class="mt-1 text-slate-600">{{ $material->description }}</p>@endif
                                @if ($material->file_path)
                                    <div class="mt-4 flex flex-wrap gap-2">
                                        @if ($material->is_pdf)
                                            <button type="button" class="btn-outline-pill" x-on:click="preview = @js(['title' => $material->title, 'url' => route('site.learning.file', $material)])"><x-icon name="eye" class="size-4" /> Lihat</button>
                                        @endif
                                        <a href="{{ route('site.learning.file', [$material, 'unduh' => 1]) }}" class="btn-outline-pill"><x-icon name="download" class="size-4" /> Unduh</a>
                                    </div>
                                @endif
                            </div>
                        </div>
                        @if ($material->youtube_id)
                            <div class="mt-5 aspect-video overflow-hidden rounded-2xl bg-tinta">
                                <iframe src="https://www.youtube-nocookie.com/embed/{{ $material->youtube_id }}" title="{{ $material->title }}" class="size-full" loading="lazy" allow="accelerometer; encrypted-media; picture-in-picture" allowfullscreen></iframe>
                            </div>
                        @endif
                    </x-site.card>
                @endforeach
            </div>
        @endif

        {{-- Pratinjau PDF --}}
        <template x-teleport="body">
            <div x-show="preview" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center bg-tinta/70 p-3 sm:p-6" x-on:click.self="preview = null" role="dialog" aria-modal="true" x-bind:aria-label="preview?.title">
                <div class="flex h-full max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-3xl bg-white">
                    <div class="flex items-center gap-3 border-b border-krem-tua px-5 py-3">
                        <p class="min-w-0 flex-1 truncate font-semibold text-tinta" x-text="preview?.title"></p>
                        <a x-bind:href="preview?.url + '?unduh=1'" class="btn-outline-pill py-2"><x-icon name="download" class="size-4" /> Unduh</a>
                        <a x-bind:href="preview?.url" target="_blank" rel="noopener" class="btn-outline-pill hidden py-2 sm:inline-flex"><x-icon name="external-link" class="size-4" /> Tab baru</a>
                        <button type="button" class="btn-icon" x-on:click="preview = null" aria-label="Tutup"><x-icon name="x" /></button>
                    </div>
                    <iframe x-bind:src="preview ? preview.url : ''" class="w-full flex-1" title="Pratinjau dokumen"></iframe>
                </div>
            </div>
        </template>
    </div>
</x-layouts.public>
