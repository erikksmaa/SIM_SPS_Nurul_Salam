{{-- Kartu ajakan PPDB (kuning mentari, garis putus-putus di dalam). Teks berganti bila PPDB sedang tutup. --}}
@php
    $period ??= \App\Models\PpdbPeriod::open();
    $whatsapp ??= preg_replace('/\D/', '', (string) setting('whatsapp'));
@endphp
<section class="py-16 sm:py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="rounded-[2rem] bg-mentari p-3 shadow-[0_6px_0_#d9a21b]">
            <div class="flex flex-col gap-8 rounded-[1.5rem] border-2 border-dashed border-tinta/25 px-6 py-9 sm:px-12 sm:py-12 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-2xl text-tinta">
                    @if ($period)
                        <p class="font-display text-lg font-bold text-tinta/80">PPDB {{ tanggal($period->start_date, 'd F') }} – {{ tanggal($period->end_date, 'd F Y') }}</p>
                        <h2 class="mt-2 font-display text-[1.875rem] leading-tight font-bold sm:text-[2.5rem]">Pendaftaran peserta didik baru sudah dibuka</h2>
                        <p class="mt-3 text-lg text-tinta/80">Isi formulir dan unggah berkas langsung dari ponsel Anda.</p>
                    @else
                        <p class="font-display text-lg font-bold text-tinta/80">PPDB belum dibuka</p>
                        <h2 class="mt-2 font-display text-[1.875rem] leading-tight font-bold sm:text-[2.5rem]">Ingin mendaftarkan Ananda tahun depan?</h2>
                        <p class="mt-3 text-lg text-tinta/80">Lihat syarat dan alur pendaftaran, atau tanyakan jadwal PPDB berikutnya kepada kami.</p>
                    @endif
                </div>
                <div class="flex shrink-0 flex-col gap-3 sm:flex-row lg:flex-col">
                    @if ($period)
                        <a href="{{ route('ppdb.register') }}" class="btn-dark-pill px-7 py-3.5 text-base">Isi formulir pendaftaran</a>
                    @else
                        <a href="{{ route('ppdb.info') }}" class="btn-dark-pill px-7 py-3.5 text-base">Lihat info PPDB</a>
                    @endif
                    @if ($whatsapp)
                        <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode('Assalamu\'alaikum, saya ingin bertanya tentang pendaftaran di '.setting('school_name', 'SPS Nurul Salam').'.') }}" target="_blank" rel="noopener"
                           class="inline-flex items-center justify-center gap-2 rounded-full border border-tinta/20 bg-mentari-soft px-7 py-3.5 text-base font-semibold text-tinta transition hover:bg-white">
                            <x-icon name="message-circle" class="size-5" /> Tanya via WhatsApp
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
