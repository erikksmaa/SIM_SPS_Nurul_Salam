<div>
    <x-site.page-hero title="Berita & artikel" lead="Kabar kegiatan sekolah dan bacaan ringan untuk Ayah Bunda.">
        <form wire:submit="$refresh" class="flex max-w-xl gap-2" role="search">
            <label for="news-search" class="sr-only">Cari judul berita</label>
            <input id="news-search" type="search" wire:model.live.debounce.400ms="search" placeholder="Cari judul berita..." class="form-control rounded-full px-5 py-3">
            <button type="submit" class="btn shrink-0 rounded-full bg-brand-800 px-6 text-white hover:bg-brand-900" style="box-shadow: 0 4px 0 var(--color-brand-950)">Cari</button>
        </form>
    </x-site.page-hero>

    <section class="py-8 sm:py-12 lg:py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex gap-2 overflow-x-auto pb-1 [scrollbar-width:none]">
                @foreach (['' => 'Semua', 'berita' => 'Berita', 'artikel' => 'Artikel'] as $value => $label)
                    <x-site.chip-filter :label="$label" :active="$type === $value" wire:click="$set('type', '{{ $value }}')" />
                @endforeach
            </div>

            <div class="mt-6 grid grid-cols-2 gap-3 sm:mt-8 sm:gap-5 lg:mt-10 lg:grid-cols-3">
                @forelse ($posts as $post)
                    @include('public.partials.post-card', ['post' => $post])
                @empty
                    <x-site.empty class="col-span-2 lg:col-span-3" icon="newspaper" title="Berita tidak ditemukan" text="Coba kata kunci lain." />
                @endforelse
            </div>

            <div class="mt-8 sm:mt-12">{{ $posts->links() }}</div>
        </div>
    </section>
</div>
