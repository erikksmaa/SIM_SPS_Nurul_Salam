{{-- Tombol WhatsApp mengambang (kanan bawah; di HP berada di atas navigasi bawah). Tampil bila nomor WhatsApp diisi di Pengaturan. --}}
@if (setting('whatsapp'))
    <a href="https://wa.me/{{ setting('whatsapp') }}" target="_blank" rel="noopener"
       class="fixed right-4 bottom-[calc(4.5rem+env(safe-area-inset-bottom))] z-30 flex size-12 items-center justify-center rounded-full bg-[#25D366] text-white shadow-lg ring-4 ring-white transition motion-safe:hover:scale-105 md:right-5 md:bottom-5 md:size-14"
       style="box-shadow: 0 4px 0 #1da851, 0 10px 24px rgba(0, 0, 0, .15)"
       aria-label="Hubungi sekolah via WhatsApp">
        <x-icon name="message-circle" class="size-6 md:size-7" />
    </a>
@endif
