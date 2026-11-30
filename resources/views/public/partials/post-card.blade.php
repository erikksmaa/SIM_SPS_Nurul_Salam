<article class="group">
    <a href="{{ route('news.show', $post) }}" class="block">
        <div class="aspect-[4/3] overflow-hidden rounded-[1.5rem] bg-brand-50">
            @if ($post->cover_url)
                <img src="{{ $post->cover_url }}" alt="" class="size-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
            @else
                <div class="flex size-full items-center justify-center bg-kawung opacity-60"><x-icon name="newspaper" class="size-10 text-brand-400" /></div>
            @endif
        </div>
        <p class="mt-4 text-xs font-semibold text-brand-600">{{ ucfirst($post->type) }} · {{ tanggal($post->published_at, 'd M Y') }}</p>
        <h3 class="mt-1 font-display text-lg leading-snug font-semibold text-tinta group-hover:text-brand-700">{{ $post->title }}</h3>
        <p class="mt-2 line-clamp-2 text-sm text-slate-500">{{ $post->excerpt }}</p>
    </a>
</article>
