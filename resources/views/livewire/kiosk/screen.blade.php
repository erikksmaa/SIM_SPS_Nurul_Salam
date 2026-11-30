<div class="relative min-h-dvh">
    <div class="pointer-events-none absolute inset-0 bg-kawung-light opacity-10"></div>

    @if (! $authorized)
        <div class="relative flex min-h-dvh flex-col items-center justify-center px-6 text-center">
            <x-logo class="size-20" />
            <h1 class="mt-6 font-display text-3xl font-semibold">Perangkat belum diaktifkan</h1>
            <p class="mt-3 max-w-md text-brand-100/80">Halaman kios <strong class="text-white">{{ $kiosk->name }}</strong> hanya bisa dibuka dari perangkat yang sudah diaktifkan. Minta admin atau TU membuat <em>link aktivasi</em> di menu <strong class="text-white">Kepegawaian → Kios Presensi</strong>, lalu buka link itu di perangkat ini.</p>
        </div>
    @else
        <div x-data="kioskScreen" x-on:kiosk-flash.window="showFlash($event.detail)" wire:poll.3s.keep-alive="poll"
             class="relative flex min-h-dvh flex-col gap-6 p-6 lg:p-10">

            {{-- Kepala: identitas & jam server --}}
            <header wire:ignore class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <x-logo class="size-14" />
                    <div class="leading-tight">
                        <p class="font-display text-2xl font-semibold">{{ setting('school_name', 'SPS Nurul Salam') }}</p>
                        <p class="text-sm text-brand-100/70">Presensi pegawai · {{ $kiosk->name }}{{ $kiosk->location ? ' · '.$kiosk->location : '' }}</p>
                    </div>
                </div>
                <div class="text-right">
                    <p class="font-display text-5xl font-semibold tabular-nums lg:text-6xl" x-text="clock()">{{ now()->format('H.i.s') }}</p>
                    <p class="text-brand-100/80" x-text="date()">{{ tanggal(now(), 'l, d F Y') }}</p>
                </div>
            </header>

            <div wire:ignore x-show="!online" x-cloak class="flex items-center gap-3 rounded-2xl bg-rose-600 px-5 py-3 font-semibold">
                <x-icon name="wifi-off" class="size-6" />
                Koneksi ke server terputus. QR tidak berlaku sampai koneksi pulih — mencoba menyambung ulang…
            </div>

            <main class="grid flex-1 items-center gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
                {{-- Mode QR dinamis --}}
                <section wire:ignore x-show="mode === 'qr'" class="flex flex-col items-center text-center">
                    <div class="relative rounded-[2rem] bg-white p-5 shadow-2xl shadow-black/30" :class="!online && 'opacity-30'">
                        <canvas x-ref="qr" class="block aspect-square w-[min(70vw,58vh,30rem)]" aria-label="QR presensi"></canvas>
                    </div>
                    <p class="mt-6 font-display text-2xl font-semibold">Pindai dengan kamera HP Anda</p>
                    <p class="mt-1 text-brand-100/80">QR berganti otomatis dalam <span class="font-semibold tabular-nums text-mentari" x-text="remaining">{{ \App\Support\KioskToken::ttl() }}</span> detik</p>
                    <div class="mt-3 h-1.5 w-64 overflow-hidden rounded-full bg-white/15">
                        <div class="h-full rounded-full bg-mentari transition-[width] duration-1000 ease-linear" :style="`width: ${ttl ? (remaining / ttl) * 100 : 0}%`"></div>
                    </div>
                    <button type="button" class="mt-8 inline-flex items-center gap-2 rounded-full bg-white/10 px-6 py-3 font-semibold ring-1 ring-white/20 transition hover:bg-white/20"
                            x-on:click="mode = 'card'; $nextTick(() => $dispatch('start-card-scanner'))">
                        <x-icon name="id-card" class="size-5" /> Pindai kartu (tanpa HP)
                    </button>
                </section>

                {{-- Mode pindai kartu QR pribadi --}}
                <section wire:ignore x-show="mode === 'card'" x-cloak class="flex flex-col items-center text-center">
                    <div x-data="qrScanner({ camera: 'user' })" x-on:start-card-scanner.window="start()" x-on:qr-detected="handleCard($event.detail)" class="w-full max-w-xl">
                        <div class="relative overflow-hidden rounded-[2rem] bg-black shadow-2xl">
                            <video x-ref="video" class="aspect-[4/3] w-full object-cover" playsinline muted></video>
                            <div x-show="!active && !error" class="absolute inset-0 flex items-center justify-center text-brand-100/80">Membuka kamera…</div>
                        </div>
                        <p x-show="error" x-text="error" class="mt-4 rounded-xl bg-rose-600/90 px-4 py-3 text-sm font-semibold"></p>
                        <p class="mt-6 font-display text-2xl font-semibold">Tunjukkan kartu QR pegawai ke kamera</p>
                        <button type="button" class="mt-6 inline-flex items-center gap-2 rounded-full bg-white/10 px-6 py-3 font-semibold ring-1 ring-white/20 transition hover:bg-white/20"
                                x-on:click="stop(); mode = 'qr'; card = null">
                            <x-icon name="qr-code" class="size-5" /> Kembali ke QR
                        </button>
                    </div>
                </section>

                {{-- Presensi terakhir hari ini (nama & jam saja) --}}
                <aside class="rounded-3xl bg-white/5 p-5 ring-1 ring-white/10">
                    <h2 class="font-display text-lg font-semibold">Presensi terakhir hari ini</h2>
                    <ul class="mt-4 space-y-3">
                        @forelse ($recent as $e)
                            <li class="flex items-center justify-between gap-3" wire:key="ev-{{ $e['type'] }}-{{ $e['time'] }}-{{ $loop->index }}">
                                <span class="flex min-w-0 items-center gap-3">
                                    <span @class(['flex size-9 shrink-0 items-center justify-center rounded-full', 'bg-emerald-400/20 text-emerald-200' => $e['type'] === 'in', 'bg-sky-400/20 text-sky-200' => $e['type'] === 'out'])>
                                        <x-icon :name="$e['type'] === 'in' ? 'log-in' : 'log-out'" class="size-4" />
                                    </span>
                                    <span class="truncate font-semibold">{{ $e['name'] }}</span>
                                </span>
                                <span class="shrink-0 tabular-nums text-brand-100/80">{{ $e['type'] === 'in' ? 'Datang' : 'Pulang' }} {{ \App\Models\StaffAttendance::clock($e['time']) }}</span>
                            </li>
                        @empty
                            <li class="text-sm text-brand-100/60">Belum ada presensi di kios ini hari ini.</li>
                        @endforelse
                    </ul>
                </aside>
            </main>

            {{-- Konfirmasi presensi dari HP pegawai (±3 detik) --}}
            <div wire:ignore x-show="flash" x-cloak x-transition.opacity class="fixed inset-0 z-40 flex items-center justify-center bg-brand-950/80 p-6">
                <div class="w-full max-w-lg rounded-[2rem] bg-white p-10 text-center text-tinta shadow-2xl">
                    <span class="mx-auto flex size-20 items-center justify-center rounded-full bg-emerald-100 text-emerald-600"><x-icon name="check" class="size-10" /></span>
                    <p class="mt-5 font-display text-3xl font-semibold" x-text="flash?.name"></p>
                    <p class="mt-2 text-xl text-slate-600">
                        <span x-text="flash?.type === 'in' ? 'Datang' : 'Pulang'"></span> <span class="tabular-nums" x-text="flash?.time"></span>
                        <template x-if="flash?.late > 0"><span class="text-amber-600"> · terlambat <span x-text="flash.late"></span> menit</span></template>
                    </p>
                </div>
            </div>

            {{-- Hasil pindai kartu --}}
            <div wire:ignore x-show="card" x-cloak x-transition.opacity class="fixed inset-0 z-40 flex items-center justify-center bg-brand-950/85 p-6">
                <div class="w-full max-w-lg rounded-[2rem] bg-white p-8 text-center text-tinta shadow-2xl">
                    <template x-if="!card?.result">
                        <p class="py-8 font-display text-2xl font-semibold">Memeriksa kartu…</p>
                    </template>
                    <template x-if="card?.result">
                        <div>
                            <span class="mx-auto flex size-20 items-center justify-center rounded-full"
                                  :class="{ 'bg-emerald-100 text-emerald-600': card.result.tone === 'success', 'bg-amber-100 text-amber-600': card.result.tone === 'warning' || card.result.tone === 'confirm' || card.result.code === 'reason_required', 'bg-rose-100 text-rose-600': card.result.tone === 'error' && card.result.code !== 'reason_required' }">
                                <span x-show="card.result.tone === 'success' || card.result.tone === 'warning'"><x-icon name="check" class="size-10" /></span>
                                <span x-show="card.result.tone === 'confirm' || card.result.code === 'reason_required'"><x-icon name="alarm-clock" class="size-10" /></span>
                                <span x-show="card.result.tone === 'error' && card.result.code !== 'reason_required'"><x-icon name="x" class="size-10" /></span>
                            </span>
                            <p class="mt-4 text-lg font-semibold text-slate-500" x-show="card.result.name" x-text="card.result.name"></p>
                            <p class="mt-1 font-display text-2xl font-semibold" x-text="card.result.title"></p>
                            <p class="mt-2 text-lg text-slate-600" x-text="card.result.message"></p>

                            <template x-if="card.result.tone === 'confirm' || card.result.code === 'reason_required'">
                                <div class="mt-6 text-left">
                                    <div class="flex flex-wrap gap-2">
                                        @foreach (['Sakit', 'Urusan keluarga', 'Tugas dinas', 'Izin kepala sekolah'] as $chip)
                                            <button type="button" class="rounded-full bg-slate-100 px-4 py-2 text-sm font-semibold hover:bg-brand-50" x-on:click="reason = @js($chip)">{{ $chip }}</button>
                                        @endforeach
                                    </div>
                                    <input type="text" x-model="reason" maxlength="255" class="form-control mt-3 text-lg" placeholder="Alasan pulang lebih awal">
                                    <div class="mt-5 flex justify-end gap-3">
                                        <button type="button" class="btn btn-secondary" x-on:click="card = null">Batal</button>
                                        <button type="button" class="btn btn-primary" x-on:click="submitCard(true)" :disabled="!reason.trim()">Ya, pulang sekarang</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <script>
            // Kios berjalan berhari-hari: sesi kedaluwarsa (419) atau perangkat dicabut (403) → muat ulang tanpa dialog
            document.addEventListener('livewire:init', () => {
                Livewire.interceptRequest(({ onError, onFailure }) => {
                    onError(({ response, preventDefault }) => {
                        preventDefault();
                        if ([403, 419].includes(response.status)) {
                            window.location.reload();
                        } else {
                            window.dispatchEvent(new Event('kiosk-offline'));
                        }
                    });
                    onFailure(() => window.dispatchEvent(new Event('kiosk-offline')));
                });
            });
        </script>
    @endif
</div>
