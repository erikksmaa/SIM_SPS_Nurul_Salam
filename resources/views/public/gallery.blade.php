<x-layouts.public title="Galeri">
    <x-site.page-hero title="Galeri kegiatan" lead="Potret keseharian anak-anak bermain, belajar, dan tumbuh bersama." />

    <section class="py-8 sm:py-12 lg:py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @forelse ($albums as $album => $photos)
                @php
                    $albumImages = $photos->filter(fn ($p) => ! $p->youtube_id && $p->url)->values();
                    $lightboxItems = $albumImages->map(fn ($p) => ['src' => $p->url, 'title' => $p->title, 'caption' => $p->caption])->all();
                @endphp
                <div class="mb-4 flex flex-wrap items-center gap-2 sm:mb-6 sm:gap-3 @if (! $loop->first) mt-10 sm:mt-14 @endif">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-mentari-soft text-amber-700"><x-icon name="camera" class="size-5" /></span>
                    <x-site.section-title :title="$album" />
                    <span class="rounded-full bg-krem px-3 py-1 text-xs font-semibold text-brand-700 ring-1 ring-krem-tua">{{ count($photos) }} dokumentasi</span>
                </div>
                <div class="columns-2 gap-3 sm:gap-4 md:columns-3 lg:columns-4">
                    @foreach ($photos as $photo)
                        @if ($photo->youtube_id)
                            <div class="relative mb-3 aspect-video break-inside-avoid overflow-hidden rounded-2xl sm:mb-4 sm:rounded-3xl bg-brand-900 ring-1 ring-krem-tua">
                                <iframe class="size-full" src="https://www.youtube.com/embed/{{ $photo->youtube_id }}" title="{{ $photo->title }}" allowfullscreen loading="lazy"></iframe>
                                <span class="pointer-events-none absolute top-2 left-2 inline-flex items-center gap-1 rounded-full bg-white/90 px-2 py-0.5 text-[11px] font-semibold text-brand-800"><x-icon name="play" class="size-3 fill-current" /> Video</span>
                            </div>
                        @elseif ($photo->url)
                            <button type="button" class="group relative mb-3 block w-full break-inside-avoid overflow-hidden rounded-2xl sm:mb-4 sm:rounded-3xl bg-krem ring-1 ring-krem-tua" x-on:click="$dispatch('lightbox', { items: @js($lightboxItems), index: {{ $albumImages->search(fn ($p) => $p->id === $photo->id) }} })">
                                <img src="{{ $photo->thumb_url }}" alt="{{ $photo->title }}" class="w-full transition duration-500 motion-safe:group-hover:scale-105" loading="lazy">
                                <span class="absolute inset-x-0 bottom-0 flex items-end justify-between gap-2 bg-gradient-to-t from-brand-950/70 to-transparent p-3 text-left text-white opacity-0 transition group-hover:opacity-100 group-focus-visible:opacity-100">
                                    <span class="line-clamp-2 text-sm font-semibold">{{ $photo->title }}</span>
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-mentari text-tinta"><x-icon name="arrow-up-right" class="size-4" /></span>
                                </span>
                            </button>
                        @endif
                    @endforeach
                </div>
            @empty
                <x-site.empty icon="images" title="Galeri masih kosong" text="Foto kegiatan akan tampil di sini setelah diunggah oleh admin sekolah." />
            @endforelse
        </div>
    </section>
</x-layouts.public>
