<div class="mx-auto flex min-h-dvh max-w-md flex-col px-4 py-6" x-data="staffScan(@js($geofence))">
    <header class="flex items-center justify-between">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
            <x-logo class="size-10 rounded-xl ring-1 ring-brand-100" />
            <span class="font-display font-semibold text-brand-800">{{ setting('school_name', 'SPS Nurul Salam') }}</span>
        </a>
        <a href="{{ route('staff.my-attendance') }}" class="btn btn-ghost btn-sm">Presensi saya</a>
    </header>

    <main class="flex flex-1 flex-col justify-center py-8">
        @php
            $tone = $result['tone'] ?? null;
            $palette = match ($tone) {
                'success' => ['bg-emerald-100 text-emerald-600', 'check'],
                'warning', 'confirm' => ['bg-amber-100 text-amber-600', 'alarm-clock'],
                default => ['bg-rose-100 text-rose-600', 'x'],
            };
        @endphp

        {{-- Sedang mencatat / perlu izin lokasi --}}
        @if ($state === 'ready')
            <div class="card p-8 text-center">
                <template x-if="!locationError">
                    <div>
                        <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-brand-50 text-brand-600">
                            <x-icon name="loader-circle" class="size-8 animate-spin" />
                        </span>
                        <p class="mt-5 font-display text-xl font-semibold" x-text="locating ? 'Mengambil lokasi…' : 'Mencatat presensi…'">Mencatat presensi…</p>
                        @if ($geofence !== 'off')<p class="mt-2 text-sm text-slate-500">Bila browser meminta izin lokasi, pilih <strong>Izinkan</strong>.</p>@endif
                    </div>
                </template>
                <template x-if="locationError">
                    <div class="text-left">
                        <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-amber-100 text-amber-600"><x-icon name="map-pin" class="size-8" /></span>
                        <p class="mt-5 text-center font-display text-xl font-semibold">Izinkan akses lokasi</p>
                        <p class="mt-2 text-center text-sm text-slate-600" x-show="locationError !== 'denied'" x-text="locationError"></p>
                        <div x-show="locationError === 'denied'" class="mt-4 space-y-3 rounded-2xl bg-slate-50 p-4 text-sm text-slate-600">
                            <p>Presensi memerlukan lokasi untuk memastikan Anda berada di sekolah.</p>
                            <p><strong>Android (Chrome):</strong> ketuk ikon gembok/pengaturan di sebelah alamat situs → <em>Izin</em> → <em>Lokasi</em> → <em>Izinkan</em>. Pastikan GPS HP aktif.</p>
                            <p><strong>iPhone (Safari):</strong> buka <em>Pengaturan</em> → <em>Privasi &amp; Keamanan</em> → <em>Layanan Lokasi</em> → <em>Safari</em> → <em>Saat Menggunakan</em>.</p>
                        </div>
                        <x-button icon="rotate-ccw" class="mt-5 w-full justify-center" x-on:click="locationError = null; send()">Coba lagi</x-button>
                        <p class="mt-3 text-center text-xs text-slate-500">QR berlaku 3 menit sejak dipindai. Lewat dari itu, pindai ulang QR di kios.</p>
                    </div>
                </template>
                @if ($result)
                    <p class="mt-5 rounded-xl bg-amber-50 p-3 text-sm text-amber-800">{{ $result['message'] }}</p>
                    <x-button variant="secondary" icon="rotate-ccw" class="mt-3 w-full justify-center" x-on:click="send()" wire:target="submit">Coba lagi</x-button>
                @endif
            </div>

        {{-- Pulang lebih awal: konfirmasi + alasan --}}
        @elseif ($state === 'confirm')
            <form class="card p-6" x-on:submit.prevent="send(true)">
                <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-amber-100 text-amber-600"><x-icon name="alarm-clock" class="size-8" /></span>
                <h1 class="mt-4 text-center font-display text-xl font-semibold">{{ $result['title'] }}</h1>
                <p class="mt-2 text-center text-sm text-slate-600">{{ $result['message'] }}</p>
                <div class="mt-5 flex flex-wrap gap-2">
                    @foreach (['Sakit', 'Urusan keluarga', 'Tugas dinas', 'Izin kepala sekolah'] as $chip)
                        <button type="button" class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold hover:bg-brand-50" wire:click="$set('reason', @js($chip))">{{ $chip }}</button>
                    @endforeach
                </div>
                <x-textarea label="Alasan pulang lebih awal" wire:model="reason" rows="2" maxlength="255" class="mt-3" required />
                <div class="mt-5 grid grid-cols-2 gap-3">
                    <x-button variant="secondary" href="{{ route('dashboard') }}" class="justify-center">Batal</x-button>
                    <x-button type="submit" icon="log-out" class="justify-center" wire:target="submit">Ya, pulang</x-button>
                </div>
            </form>

        {{-- Hasil --}}
        @elseif ($state === 'done')
            <div class="card p-8 text-center">
                <span class="mx-auto flex size-20 items-center justify-center rounded-full {{ $palette[0] }}"><x-icon :name="$palette[1]" class="size-10" /></span>
                <h1 class="mt-5 font-display text-2xl font-semibold">{{ $result['title'] }}</h1>
                <p class="mt-2 text-lg text-slate-600">{{ $result['message'] }}</p>
                <div class="mt-8 grid gap-3">
                    @if (in_array($result['code'], ['expired', 'kiosk_unknown', 'outside_area', 'rate_limited'], true))
                        <x-button icon="scan-line" wire:click="rescan" class="justify-center">Pindai ulang</x-button>
                    @endif
                    <x-button variant="{{ $tone === 'error' ? 'secondary' : 'primary' }}" href="{{ route('dashboard') }}" class="justify-center">Selesai</x-button>
                </div>
            </div>
        @endif

        {{-- Pemindai di dalam aplikasi (untuk HP yang kamera bawaannya tidak membuka link QR) --}}
        @if ($state === 'idle')
            <div class="card p-6" x-data="qrScanner({ camera: 'environment' })" x-on:qr-detected="if (onDetected($event.detail)) stop()">
                <h1 class="font-display text-xl font-semibold">Presensi pegawai</h1>
                <p class="mt-1 text-sm text-slate-600">Arahkan kamera ke QR di layar kios presensi. Bisa juga memakai aplikasi kamera bawaan HP.</p>

                <div x-show="active" x-cloak class="mt-5 overflow-hidden rounded-2xl bg-black">
                    <video x-ref="video" class="aspect-square w-full object-cover" playsinline muted></video>
                </div>
                <p x-show="error" x-cloak x-text="error" class="mt-4 rounded-xl bg-rose-50 p-3 text-sm text-rose-700"></p>

                <div class="mt-5">
                    <x-button icon="scan-line" class="w-full justify-center" x-show="!active" x-on:click="start()">Buka pemindai</x-button>
                    <x-button variant="secondary" class="w-full justify-center" x-show="active" x-cloak x-on:click="stop()">Tutup pemindai</x-button>
                </div>

                <div class="mt-6 flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3 text-sm">
                    <span class="text-slate-500">Hari ini</span>
                    <span class="font-semibold">
                        @if ($today?->check_in)
                            Datang {{ \App\Models\StaffAttendance::clock($today->check_in) }}{{ $today->check_out ? ' · Pulang '.\App\Models\StaffAttendance::clock($today->check_out) : '' }}
                        @elseif ($today)
                            {{ $today->status_label }}
                        @else
                            Belum presensi
                        @endif
                    </span>
                </div>
            </div>
        @endif
    </main>
</div>
