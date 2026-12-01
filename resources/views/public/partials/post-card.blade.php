<article class="group">
    <a href="{{ route('news.show', $post) }}" class="block">
        <div class="aspect-[4/3] overflow-hidden rounded-3xl bg-krem ring-1 ring-krem-tua">
            @if ($post->cover_url)
                <img src="{{ $post->cover_thumb_url }}" alt="" class="size-full object-cover transition duration-500 motion-safe:group-hover:scale-105" loading="lazy">
            @else
                <div class="flex size-full items-center justify-center bg-titik-coklat">
                    <span class="flex size-20 items-center justify-center rounded-3xl bg-white text-brand-500 shadow-sm ring-1 ring-krem-tua"><x-icon name="newspaper" class="size-10" /></span>
                </div>
            @endif
        </div>
        <p class="mt-4 flex items-center gap-2 text-xs text-slate-500"><x-site.badge :color="$post->type === 'artikel' ? 'biru' : 'kuning'">{{ ucfirst($post->type) }}</x-site.badge> {{ tanggal($post->published_at, 'd M Y') }}</p>
        <h3 class="mt-2 font-display text-xl leading-snug font-semibold text-tinta group-hover:text-brand-700">{{ $post->title }}</h3>
        <p class="mt-2 line-clamp-2 text-sm text-slate-500">{{ $post->excerpt }}</p>
    </a>
</article>
