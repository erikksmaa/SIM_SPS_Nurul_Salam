<section class="py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="relative overflow-hidden rounded-[2.25rem] border-2 border-mentari bg-brand-700 px-8 py-14 text-white sm:px-14">
            <div class="pointer-events-none absolute inset-0 bg-kawung-light opacity-20"></div>
            {{-- Cincin konsentris tipis di sisi kanan --}}
            <svg class="pointer-events-none absolute top-1/2 -right-24 size-96 -translate-y-1/2 text-white/15" viewBox="0 0 200 200" fill="none" stroke="currentColor" aria-hidden="true">
                <circle cx="100" cy="100" r="28" stroke-width="1.5"/>
                <circle cx="100" cy="100" r="50" stroke-width="1.25"/>
                <circle cx="100" cy="100" r="72" stroke-width="1" stroke-dasharray="4 6"/>
                <circle cx="100" cy="100" r="94" stroke-width="1"/>
                <circle cx="50" cy="100" r="4" fill="#f5b52e" stroke="none"/>
                <circle cx="149" cy="46" r="3" fill="#e2577f" stroke="none"/>
            </svg>
            <div class="relative max-w-2xl">
                <h2 class="font-display text-3xl font-semibold sm:text-4xl">Siap mengenalkan Ananda pada sekolah pertamanya?</h2>
                <p class="mt-3 text-brand-100/85">Pendaftaran online hanya butuh 10 menit. Siapkan foto akta kelahiran, KK, dan pas foto anak.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('ppdb.register') }}" class="btn rounded-xl bg-mentari px-6 py-3.5 text-base font-bold text-tinta hover:brightness-95">Isi formulir pendaftaran <x-icon name="arrow-up-right" class="size-5" /></a>
                    <a href="{{ route('contact') }}" class="btn rounded-xl border border-white/30 bg-white/10 px-6 py-3.5 text-base text-white hover:bg-white/20">Tanya dulu</a>
                </div>
            </div>
        </div>
    </div>
</section>
