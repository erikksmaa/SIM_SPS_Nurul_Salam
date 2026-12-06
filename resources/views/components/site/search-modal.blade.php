{{--
    Modal pencarian website: dibuka dari tombol cari di navbar (event "site-search") atau Ctrl/⌘ K.
    Mengirim kata kunci ke halaman /cari; berisi pintasan halaman yang sering dicari.
--}}
@if (Route::has('site.search'))
    <div x-data="{ open: false, show() { this.open = true; this.$nextTick(() => this.$refs.input.focus()) } }"
         x-on:site-search.window="show()"
         x-on:keydown.window.prevent.ctrl.k="show()" x-on:keydown.window.prevent.meta.k="show()"
         x-on:keydown.escape.window="open = false">
        <template x-teleport="body">
            <div x-show="open" x-cloak class="fixed inset-0 z-[60] flex items-start justify-center p-4 pt-[12vh]" role="dialog" aria-modal="true" aria-label="Cari di website">
                <div x-show="open" x-transition.opacity class="absolute inset-0 bg-tinta/45" x-on:click="open = false"></div>
                <div x-show="open" x-trap.noscroll="open" x-transition:enter="transition duration-150 ease-out" x-transition:enter-start="translate-y-2 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
                     class="relative w-full max-w-xl overflow-hidden rounded-3xl bg-white shadow-2xl">
                    <form action="{{ route('site.search') }}" method="get" role="search" class="flex items-center gap-3 border-b border-krem-tua px-5">
                        <x-icon name="search" class="size-5 text-slate-400" />
                        <label for="site-search-input" class="sr-only">Kata kunci</label>
                        <input x-ref="input" id="site-search-input" type="search" name="q" minlength="2" maxlength="100" placeholder="Cari berita, agenda, dokumen..." class="h-16 min-w-0 flex-1 bg-transparent text-lg outline-none" autocomplete="off">
                        <kbd class="hidden rounded-md border border-krem-tua bg-krem px-1.5 py-0.5 text-xs font-semibold text-slate-500 sm:block">Esc</kbd>
                    </form>
                    <div class="p-5">
                        <p class="text-xs font-bold tracking-wide text-slate-500 uppercase">Sering dicari</p>
                        <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                            @foreach (array_filter([
                                ['PPDB online', 'ppdb.info', 'ticket'],
                                ['Agenda & kalender', 'agenda', 'calendar-days'],
                                ['Dokumen sekolah', 'site.documents', 'file-text'],
                                ['Guru & staf', 'teachers', 'users-round'],
                                ['Saran & pengaduan', 'site.feedback', 'lightbulb'],
                                ['Lokasi sekolah', 'site.location', 'map-pin'],
                            ], fn ($link) => Route::has($link[1])) as [$label, $route, $icon])
                                <li>
                                    <a href="{{ route($route) }}" class="flex items-center gap-3 rounded-2xl p-2 text-sm font-semibold text-slate-700 hover:bg-krem">
                                        <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-krem text-brand-700 ring-1 ring-krem-tua"><x-icon :name="$icon" class="size-4" /></span>
                                        {{ $label }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </template>
    </div>
@endif
