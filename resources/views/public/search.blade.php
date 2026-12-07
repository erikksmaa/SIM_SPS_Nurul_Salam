<x-layouts.public :title="filled($query) ? 'Cari: '.$query : 'Cari'" description="Cari berita, agenda, kegiatan, materi, dokumen, dan informasi lain di website sekolah." noindex>
    <x-site.page-hero title="Hasil pencarian" :lead="filled($query) ? ($total ? $total.' hasil untuk “'.$query.'”' : null) : 'Ketik kata kunci, misalnya “PPDB”, “libur”, atau “seragam”.'">
        <form action="{{ route('site.search') }}" method="get" role="search" class="flex max-w-2xl flex-wrap gap-3">
            <label for="search-page-input" class="sr-only">Kata kunci</label>
            <div class="relative min-w-0 flex-1">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
                <input id="search-page-input" type="search" name="q" value="{{ $query }}" minlength="2" maxlength="100" placeholder="Cari di website..." class="h-12 w-full rounded-full border border-krem-tua bg-white pr-4 pl-12 text-base outline-none focus:border-brand-400 focus:ring-2 focus:ring-brand-200" autofocus>
            </div>
            <button type="submit" class="btn-dark-pill h-12">Cari</button>
        </form>
    </x-site.page-hero>

    <section class="py-8 sm:py-12 lg:py-14">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            @if (mb_strlen($query) < 2)
                <x-site.empty icon="search" title="Mau cari apa?" text="Masukkan minimal 2 huruf. Anda juga bisa menekan Ctrl K di halaman mana pun untuk membuka pencarian." />
            @elseif (! $groups)
                <x-site.empty icon="search-x" title="Tidak ditemukan" text="Belum ada hasil untuk “{{ $query }}”. Coba kata lain yang lebih umum, atau tanyakan langsung kepada kami.">
                    <div class="flex flex-wrap justify-center gap-3">
                        <a href="{{ route('faq') }}" class="btn-outline-pill">Pertanyaan umum</a>
                        <a href="{{ route('contact') }}" class="btn-dark-pill">Hubungi kami</a>
                    </div>
                </x-site.empty>
            @else
                <div class="space-y-12">
                    @foreach ($groups as $group)
                        <section aria-labelledby="hasil-{{ $loop->index }}">
                            <h2 id="hasil-{{ $loop->index }}" class="flex items-center gap-3 font-display text-xl font-bold text-tinta">
                                <span class="flex size-10 items-center justify-center rounded-xl bg-krem text-brand-700 ring-1 ring-krem-tua"><x-icon :name="$group['icon']" class="size-5" /></span>
                                {{ $group['label'] }} <span class="text-base font-semibold text-slate-400">{{ count($group['items']) }}</span>
                            </h2>
                            <ul class="mt-4 space-y-3">
                                @foreach ($group['items'] as $item)
                                    <li>
                                        <a href="{{ $item['url'] }}" class="group block rounded-3xl border border-krim bg-krim p-5 transition hover:border-brand-200 motion-safe:hover:-translate-y-0.5">
                                            <span class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                                                <span class="font-semibold text-tinta group-hover:text-brand-700">{{ $item['title'] }}</span>
                                                @if ($item['meta'])<span class="text-sm text-slate-500">{{ $item['meta'] }}</span>@endif
                                            </span>
                                            @if ($item['text'])<span class="mt-1 line-clamp-2 block text-slate-600">{{ $item['text'] }}</span>@endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</x-layouts.public>
