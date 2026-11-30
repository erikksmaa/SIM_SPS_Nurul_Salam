<div>
    @include('public.partials.page-hero', ['heading' => 'Berita & artikel', 'lead' => 'Kabar kegiatan sekolah dan bacaan ringan untuk Ayah Bunda.'])

    <section class="py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center gap-3">
                <x-search wire:model.live.debounce.400ms="search" placeholder="Cari judul berita..." class="w-full sm:w-80" />
                @foreach (['' => 'Semua', 'berita' => 'Berita', 'artikel' => 'Artikel'] as $value => $label)
                    <button type="button" wire:click="$set('type', '{{ $value }}')" @class(['rounded-full px-4 py-2 text-sm font-semibold transition', 'bg-brand-700 text-white' => $type === $value, 'bg-slate-100 text-slate-600 hover:bg-slate-200' => $type !== $value])>{{ $label }}</button>
                @endforeach
            </div>

            <div class="mt-10 grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($posts as $post)
                    @include('public.partials.post-card', ['post' => $post])
                @empty
                    <x-empty class="sm:col-span-3" icon="newspaper" title="Berita tidak ditemukan" text="Coba kata kunci lain." />
                @endforelse
            </div>

            <div class="mt-12">{{ $posts->links() }}</div>
        </div>
    </section>
</div>
