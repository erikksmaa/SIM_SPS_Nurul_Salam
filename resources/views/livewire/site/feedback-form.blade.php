<div>
    <x-site.page-hero title="Saran & pengaduan" lead="Sampaikan saran, keluhan, atau apresiasi untuk sekolah. Setiap kiriman mendapat kode tiket untuk melihat tanggapan kami." :breadcrumbs="['Kontak' => route('contact')]">
        <x-site.tabs-pill fade="from-kertas" label="Saran & pengaduan" :items="[
            ['label' => 'Kirim saran / pengaduan', 'href' => route('site.feedback'), 'active' => true],
            ['label' => 'Cek tiket', 'href' => route('site.feedback.check'), 'active' => false],
        ]" />
    </x-site.page-hero>

    <section class="py-8 sm:py-12 lg:py-14">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 sm:px-6 lg:grid-cols-[1.5fr_1fr] lg:px-8">
            <x-site.card :hover="false" class="p-6 sm:p-9">
                @if ($ticketCode)
                    <div class="py-6 text-center" x-data="{ copied: false }">
                        <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-mentari-soft text-amber-700"><x-icon name="ticket" class="size-8" /></span>
                        <h2 class="mt-5 font-display text-2xl font-bold text-brand-900">Terima kasih, kiriman Anda diterima</h2>
                        <p class="mx-auto mt-2 max-w-md text-slate-600">Simpan kode tiket ini. Gunakan bersama 4 digit akhir nomor HP Anda untuk melihat tanggapan sekolah.</p>
                        <div class="mx-auto mt-7 flex max-w-xs items-center justify-between gap-3 rounded-2xl border-2 border-dashed border-mentari bg-mentari-soft/50 px-5 py-4">
                            <span class="font-display text-2xl font-bold tracking-widest text-tinta" data-ticket-code>{{ $ticketCode }}</span>
                            <button type="button" class="btn-icon size-10 rounded-full bg-white" x-on:click="navigator.clipboard?.writeText('{{ $ticketCode }}'); copied = true; setTimeout(() => copied = false, 2000)" aria-label="Salin kode tiket">
                                <x-icon name="copy" class="size-4" x-show="! copied" /><x-icon name="check" class="size-4 text-emerald-600" x-show="copied" x-cloak />
                            </button>
                        </div>
                        <div class="mt-8 flex flex-wrap justify-center gap-3">
                            <a href="{{ route('site.feedback.check', ['kode' => $ticketCode]) }}" class="btn-dark-pill">Cek tiket</a>
                            <button type="button" wire:click="startOver" class="btn-outline-pill">Kirim lagi</button>
                        </div>
                    </div>
                @else
                    <form wire:submit="send" class="space-y-6">
                        <fieldset>
                            <legend class="form-label">Jenis kiriman</legend>
                            <div class="mt-1 grid grid-cols-3 gap-2 sm:gap-3">
                                @foreach (\App\Models\FeedbackTicket::CATEGORIES as $key => [$label, $icon])
                                    <label @class(['flex cursor-pointer flex-col items-center gap-1.5 rounded-2xl border p-2.5 text-center transition sm:flex-row sm:gap-3 sm:p-3.5 sm:text-left has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-400', 'border-brand-700 bg-krem' => $category === $key, 'border-krem-tua hover:border-brand-200' => $category !== $key])>
                                        <input type="radio" wire:model.live="category" value="{{ $key }}" class="sr-only">
                                        <span @class(['flex size-9 shrink-0 items-center justify-center rounded-xl sm:size-10', 'bg-brand-800 text-white' => $category === $key, 'bg-krem text-brand-700' => $category !== $key])><x-icon :name="$icon" class="size-5" /></span>
                                        <span class="text-sm font-semibold text-tinta sm:text-base">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <x-checkbox wire:model.live="anonymous" label="Kirim sebagai anonim (nama tidak dicatat)" />

                        <div class="grid gap-5 sm:grid-cols-2">
                            @unless ($anonymous)
                                <x-input label="Nama" wire:model="name" autocomplete="name" required class="sm:col-span-2" />
                            @endunless
                            <x-input label="Nomor HP / WhatsApp" wire:model="phone" inputmode="tel" autocomplete="tel" required :hint="$anonymous ? 'Hanya 4 digit akhir yang disimpan, untuk cek tiket.' : 'Dipakai untuk cek tiket & dihubungi bila perlu.'" />
                            @unless ($anonymous)
                                <x-input label="Email (opsional)" type="email" wire:model="email" autocomplete="email" />
                            @endunless
                        </div>

                        <x-textarea label="Isi pesan" wire:model="message" rows="6" required placeholder="Ceritakan dengan jelas: apa yang terjadi, kapan, dan harapan Anda." />

                        <x-file-input label="Lampiran gambar (opsional)" wire:model="photo" :file="$photo" accept="image/*" hint="JPG atau PNG, maks. 5 MB. Jangan unggah foto anak lain." />

                        <div class="flex flex-wrap items-center gap-4">
                            <button type="submit" class="btn-dark-pill" wire:loading.attr="disabled" wire:target="send,photo">
                                <x-icon name="send" class="size-4" /> Kirim
                            </button>
                            <p class="text-sm text-slate-500">Hanya kepala sekolah dan admin yang dapat membaca kiriman ini.</p>
                        </div>
                    </form>
                @endif
            </x-site.card>

            <aside class="space-y-6">
                <x-site.card :hover="false" class="bg-krem p-6 sm:p-7">
                    <h2 class="font-display text-xl font-bold text-tinta">Cara kerjanya</h2>
                    <ol class="mt-5 space-y-5">
                        @foreach ([
                            ['send', 'Kirim pesan', 'Pilih jenis, tulis pesan, dan lampirkan gambar bila perlu.'],
                            ['ticket', 'Simpan kode tiket', 'Kode muncul setelah terkirim, misalnya SP-7K3QX9.'],
                            ['search', 'Cek tanggapan', 'Masukkan kode tiket dan 4 digit akhir nomor HP Anda.'],
                        ] as $index => [$icon, $title, $text])
                            <li class="flex gap-4">
                                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white text-brand-700 ring-1 ring-krem-tua"><x-icon :name="$icon" class="size-5" /></span>
                                <span><span class="block font-semibold text-tinta">{{ $index + 1 }}. {{ $title }}</span><span class="text-slate-600">{{ $text }}</span></span>
                            </li>
                        @endforeach
                    </ol>
                </x-site.card>
                <x-site.card :hover="false" class="p-6 sm:p-7">
                    <h2 class="font-display text-xl font-bold text-tinta">Butuh jawaban cepat?</h2>
                    <p class="mt-2 text-slate-600">Untuk pertanyaan pendaftaran atau jadwal, gunakan halaman kontak atau lihat pertanyaan umum.</p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="{{ route('contact') }}" class="btn-outline-pill">Hubungi kami</a>
                        <a href="{{ route('faq') }}" class="btn-outline-pill">Pertanyaan umum</a>
                    </div>
                </x-site.card>
            </aside>
        </div>
    </section>
</div>
