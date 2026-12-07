<article class="group h-full overflow-hidden rounded-[1.25rem] bg-krim sm:rounded-[1.75rem]">
    <a href="{{ route('news.show', $post) }}" class="flex h-full flex-col">
        <div class="aspect-[4/3] overflow-hidden bg-pasir">
            @if ($post->cover_url)
                <img src="{{ $post->cover_thumb_url }}" alt="" class="size-full object-cover transition duration-500 motion-safe:group-hover:scale-105" loading="lazy">
            @else
                <x-site.illustration :icon="$post->type === 'artikel' ? 'book-open' : 'newspaper'" :tone="$post->type === 'artikel' ? 'biru' : 'kuning'" class="size-full" />
            @endif
        </div>
        <div class="flex flex-1 flex-col p-3 sm:p-5">
            <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] font-semibold text-redup sm:text-xs"><x-site.badge :color="$post->type === 'artikel' ? 'biru' : 'kuning'">{{ ucfirst($post->type) }}</x-site.badge> {{ tanggal($post->published_at, 'd M Y') }}</p>
            <h3 class="mt-2 line-clamp-3 text-[0.9375rem] leading-snug font-extrabold text-kakao group-hover:text-cokelat sm:mt-3 sm:text-lg">{{ $post->title }}</h3>
            <p class="mt-2 line-clamp-2 hidden text-sm text-redup sm:block">{{ $post->excerpt }}</p>
        </div>
    </a>
</article>
