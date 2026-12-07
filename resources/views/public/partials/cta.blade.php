{{-- Blok ajakan PPDB (tema Cokelat hangat): kotak madu besar, judul kakao, tombol kakao & krim. Teks berganti bila PPDB tutup. --}}
@php
    $period ??= \App\Models\PpdbPeriod::open();
    $whatsapp ??= preg_replace('/\D/', '', (string) setting('whatsapp'));
@endphp
<section class="py-8 sm:py-12 lg:py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="relative overflow-hidden rounded-[1.75rem] bg-madu px-5 py-8 sm:rounded-[2.5rem] sm:px-12 sm:py-12 lg:px-14 lg:py-14">
            <span class="pointer-events-none absolute -top-16 -right-16 size-64 rounded-full border-[18px] border-kakao/10" aria-hidden="true"></span>
            <span class="pointer-events-none absolute -bottom-20 left-1/2 size-48 rounded-full bg-[#f5c25c]" aria-hidden="true"></span>
            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between lg:gap-10">
                <div class="max-w-2xl text-kakao">
                    @if ($period)
                        <p class="text-xs font-extrabold tracking-[0.08em] uppercase sm:text-sm">PPDB {{ tanggal($period->start_date, 'd F') }} – {{ tanggal($period->end_date, 'd F Y') }}</p>
                        <h2 class="mt-2 text-[1.75rem] sm:mt-3 sm:text-[2.5rem] lg:text-[3.25rem]">Pendaftaran peserta didik baru sudah dibuka</h2>
                        <p class="mt-3 font-semibold text-kakao/80 sm:text-lg">Isi formulir dan unggah berkas langsung dari ponsel Anda.</p>
                    @else
                        <p class="text-xs font-extrabold tracking-[0.08em] uppercase sm:text-sm">PPDB belum dibuka</p>
                        <h2 class="mt-2 text-[1.75rem] sm:mt-3 sm:text-[2.5rem] lg:text-[3.25rem]">Ingin mendaftarkan Ananda tahun depan?</h2>
                        <p class="mt-3 font-semibold text-kakao/80 sm:text-lg">Lihat syarat dan alur pendaftaran, atau tanyakan jadwal PPDB berikutnya kepada kami.</p>
                    @endif
                </div>
                <div class="grid shrink-0 grid-cols-2 gap-2 sm:flex sm:gap-3 lg:flex-col">
                    @if ($period)
                        <a href="{{ route('ppdb.register') }}" class="btn-dark-pill px-4 py-3 text-sm sm:px-8 sm:py-4 sm:text-base"><span class="sm:hidden">Daftar sekarang</span><span class="hidden sm:inline">Isi formulir pendaftaran</span> <x-icon name="arrow-right" class="size-4" /></a>
                    @else
                        <a href="{{ route('ppdb.info') }}" class="btn-dark-pill px-4 py-3 text-sm sm:px-8 sm:py-4 sm:text-base">Lihat info PPDB <x-icon name="arrow-right" class="size-4" /></a>
                    @endif
                    @if ($whatsapp)
                        <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode('Assalamu\'alaikum, saya ingin bertanya tentang pendaftaran di '.setting('school_name', 'SPS Nurul Salam').'.') }}" target="_blank" rel="noopener"
                           class="inline-flex items-center justify-center gap-2 rounded-full bg-krim px-4 py-3 text-sm font-bold text-kakao transition hover:bg-white sm:px-8 sm:py-4 sm:text-base">
                            <x-icon name="message-circle" class="size-5" /> <span class="sm:hidden">WhatsApp</span><span class="hidden sm:inline">Tanya via WhatsApp</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
