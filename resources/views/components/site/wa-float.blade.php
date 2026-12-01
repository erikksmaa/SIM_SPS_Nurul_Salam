{{-- Tombol WhatsApp mengambang (kanan bawah). Tampil bila nomor WhatsApp diisi di Pengaturan. --}}
@if (setting('whatsapp'))
    <a href="https://wa.me/{{ setting('whatsapp') }}" target="_blank" rel="noopener"
       class="fixed right-5 bottom-5 z-30 flex size-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-lg ring-4 ring-white transition motion-safe:hover:scale-105"
       style="box-shadow: 0 4px 0 #1da851, 0 10px 24px rgba(0, 0, 0, .15)"
       aria-label="Hubungi sekolah via WhatsApp">
        <x-icon name="message-circle" class="size-7" />
    </a>
@endif
