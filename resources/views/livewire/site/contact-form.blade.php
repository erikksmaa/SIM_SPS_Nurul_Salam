<div class="rounded-3xl border border-krem-tua bg-white p-6 sm:p-9">
    @if ($sent)
        <div class="py-10 text-center">
            <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-brand-50 text-brand-600"><x-icon name="send" class="size-7" /></span>
            <p class="mt-5 font-display text-2xl font-semibold text-brand-900">Pesan terkirim</p>
            <p class="mt-2 text-slate-600">Terima kasih. Staf kami akan membalas melalui WhatsApp atau email dalam 1×24 jam kerja.</p>
            <button type="button" wire:click="$set('sent', false)" class="btn-outline-pill mt-6">Kirim pesan lain</button>
        </div>
    @else
        <h2 class="font-display text-2xl font-bold text-brand-900">Kirim pertanyaan</h2>
        <p class="mt-1 text-slate-600">Kami membalas melalui WhatsApp atau email dalam 1×24 jam kerja.</p>
        <form wire:submit="send" class="mt-6 grid gap-5 sm:grid-cols-2">
            <x-input label="Nama" wire:model="name" required class="sm:col-span-2" />
            <x-input label="Nomor WhatsApp" wire:model="phone" inputmode="tel" required />
            <x-input label="Email" type="email" wire:model="email" />
            <x-select label="Perihal" wire:model="subject" class="sm:col-span-2" :options="array_combine($s = ['Informasi pendaftaran', 'Biaya sekolah', 'Kunjungan sekolah', 'Lainnya'], $s)" />
            <x-textarea label="Pesan" wire:model="message" rows="5" required class="sm:col-span-2" />
            <div class="sm:col-span-2">
                <button type="submit" class="btn-dark-pill" wire:loading.attr="disabled" wire:target="send"><x-icon name="send" class="size-4" /> Kirim pesan</button>
            </div>
        </form>
    @endif
</div>
