<x-layouts.public :title="$post->title" :description="$post->excerpt ?: $post->body" :image="$post->cover_url" type="article">
    @push('head')
        <meta property="article:published_time" content="{{ $post->published_at?->toIso8601String() }}">
        <script type="application/ld+json">{!! json_encode(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => \Illuminate\Support\Str::limit($post->title, 110),
            'description' => $post->excerpt,
            'image' => $post->cover_url ? [url($post->cover_url)] : null,
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => $post->updated_at?->toIso8601String(),
            'mainEntityOfPage' => route('news.show', $post),
            'publisher' => ['@type' => 'Organization', 'name' => setting('school_full_name', setting('school_name')), 'url' => route('home')],
        ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endpush
    <article class="py-8 sm:py-12 lg:py-14">
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            <a href="{{ route('news.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700"><x-icon name="arrow-left" class="size-4" /> Semua berita</a>
            <p class="mt-6 text-sm font-semibold text-brand-600">{{ ucfirst($post->type) }} · {{ tanggal($post->published_at) }}</p>
            <h1 class="mt-2 font-display text-4xl leading-tight font-semibold text-brand-900 sm:text-5xl">{{ $post->title }}</h1>
            @if ($post->cover_url)
                <img src="{{ $post->cover_url }}" alt="" class="mt-5 aspect-[16/9] w-full rounded-[1.25rem] object-cover sm:mt-8 sm:rounded-[2rem]">
            @endif
            <div class="prose-sps mt-10">{!! \Illuminate\Support\Str::markdown($post->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
        </div>
    </article>

    @if ($related->isNotEmpty())
        <section class="border-t border-slate-100 py-8 sm:py-12 lg:py-14">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 class="font-display text-2xl font-semibold text-brand-900">Berita lainnya</h2>
                <div class="mt-5 grid grid-cols-2 gap-3 sm:mt-8 sm:grid-cols-3 sm:gap-5">
                    @foreach ($related as $item)
                        @include('public.partials.post-card', ['post' => $item])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts.public>
