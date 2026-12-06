{{-- Blok ajakan PPDB (tema Cokelat hangat): kotak madu besar, judul kakao, tombol kakao & krim. Teks berganti bila PPDB tutup. --}}
@php
    $period ??= \App\Models\PpdbPeriod::open();
    $whatsapp ??= preg_replace('/\D/', '', (string) setting('whatsapp'));
@endphp
<section class="py-16 sm:py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="relative overflow-hidden rounded-[2.5rem] bg-madu px-7 py-12 sm:px-14 sm:py-16">
            <span class="pointer-events-none absolute -top-16 -right-16 size-64 rounded-full border-[18px] border-kakao/10" aria-hidden="true"></span>
            <span class="pointer-events-none absolute -bottom-20 left-1/2 size-48 rounded-full bg-[#f5c25c]" aria-hidden="true"></span>
            <div class="relative flex flex-col gap-10 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-2xl text-kakao">
                    @if ($period)
                        <p class="text-sm font-extrabold tracking-[0.08em] uppercase">PPDB {{ tanggal($period->start_date, 'd F') }} – {{ tanggal($period->end_date, 'd F Y') }}</p>
                        <h2 class="mt-3 text-[2.25rem] sm:text-[3.5rem]">Pendaftaran peserta didik baru sudah dibuka</h2>
                        <p class="mt-4 text-lg font-semibold text-kakao/80">Isi formulir dan unggah berkas langsung dari ponsel Anda.</p>
                    @else
                        <p class="text-sm font-extrabold tracking-[0.08em] uppercase">PPDB belum dibuka</p>
                        <h2 class="mt-3 text-[2.25rem] sm:text-[3.5rem]">Ingin mendaftarkan Ananda tahun depan?</h2>
                        <p class="mt-4 text-lg font-semibold text-kakao/80">Lihat syarat dan alur pendaftaran, atau tanyakan jadwal PPDB berikutnya kepada kami.</p>
                    @endif
                </div>
                <div class="flex shrink-0 flex-col gap-3 sm:flex-row lg:flex-col">
                    @if ($period)
                        <a href="{{ route('ppdb.register') }}" class="btn-dark-pill px-8 py-4 text-base">Isi formulir pendaftaran <x-icon name="arrow-right" class="size-4" /></a>
                    @else
                        <a href="{{ route('ppdb.info') }}" class="btn-dark-pill px-8 py-4 text-base">Lihat info PPDB <x-icon name="arrow-right" class="size-4" /></a>
                    @endif
                    @if ($whatsapp)
                        <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode('Assalamu\'alaikum, saya ingin bertanya tentang pendaftaran di '.setting('school_name', 'SPS Nurul Salam').'.') }}" target="_blank" rel="noopener"
                           class="inline-flex items-center justify-center gap-2 rounded-full bg-krim px-8 py-4 text-base font-bold text-kakao transition hover:bg-white">
                            <x-icon name="message-circle" class="size-5" /> Tanya via WhatsApp
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
