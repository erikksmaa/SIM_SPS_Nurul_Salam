<x-layouts.public title="Galeri">
    @include('public.partials.page-hero', ['heading' => 'Galeri kegiatan', 'lead' => 'Potret keseharian anak-anak bermain, belajar, dan tumbuh bersama.'])

    <section x-data="{ photo: null }" class="py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @forelse ($albums as $album => $photos)
                <h2 class="mb-6 font-display text-2xl font-semibold text-brand-900 @if (! $loop->first) mt-14 @endif">{{ $album }}</h2>
                <div class="columns-2 gap-4 md:columns-3 lg:columns-4">
                    @foreach ($photos as $photo)
                        @if ($photo->youtube_id)
                            <div class="mb-4 aspect-video break-inside-avoid overflow-hidden rounded-2xl">
                                <iframe class="size-full" src="https://www.youtube.com/embed/{{ $photo->youtube_id }}" title="{{ $photo->title }}" allowfullscreen loading="lazy"></iframe>
                            </div>
                        @elseif ($photo->url)
                            <button type="button" class="mb-4 block w-full break-inside-avoid overflow-hidden rounded-2xl" x-on:click="photo = @js(['src' => $photo->url, 'title' => $photo->title, 'caption' => $photo->caption])">
                                <img src="{{ $photo->url }}" alt="{{ $photo->title }}" class="w-full transition duration-500 hover:scale-105" loading="lazy">
                            </button>
                        @endif
                    @endforeach
                </div>
            @empty
                <x-empty icon="images" title="Galeri masih kosong" text="Foto kegiatan akan tampil di sini setelah diunggah oleh admin sekolah." />
            @endforelse
        </div>

        <div x-show="photo" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-tinta/90 p-4" x-on:click="photo = null" x-on:keydown.escape.window="photo = null">
            <figure class="max-w-4xl" x-on:click.stop>
                <img :src="photo?.src" :alt="photo?.title" class="max-h-[80vh] rounded-2xl">
                <figcaption class="mt-3 text-center text-white"><span class="font-semibold" x-text="photo?.title"></span> <span class="text-white/70" x-text="photo?.caption"></span></figcaption>
            </figure>
        </div>
    </section>
</x-layouts.public>
