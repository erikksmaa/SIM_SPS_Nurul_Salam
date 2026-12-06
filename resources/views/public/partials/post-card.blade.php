<article class="group">
    <a href="{{ route('news.show', $post) }}" class="block">
        <div class="aspect-[4/3] overflow-hidden rounded-3xl bg-krem ring-1 ring-krem-tua">
            @if ($post->cover_url)
                <img src="{{ $post->cover_thumb_url }}" alt="" class="size-full object-cover transition duration-500 motion-safe:group-hover:scale-105" loading="lazy">
            @else
                <x-site.illustration :icon="$post->type === 'artikel' ? 'book-open' : 'newspaper'" :tone="$post->type === 'artikel' ? 'biru' : 'kuning'" class="size-full" />
            @endif
        </div>
        <p class="mt-4 flex items-center gap-2 text-xs text-slate-500"><x-site.badge :color="$post->type === 'artikel' ? 'biru' : 'kuning'">{{ ucfirst($post->type) }}</x-site.badge> {{ tanggal($post->published_at, 'd M Y') }}</p>
        <h3 class="mt-2 font-display text-xl leading-snug font-bold text-tinta group-hover:text-brand-700 sm:text-[1.375rem]">{{ $post->title }}</h3>
        <p class="mt-2 line-clamp-2 text-slate-600">{{ $post->excerpt }}</p>
    </a>
</article>
