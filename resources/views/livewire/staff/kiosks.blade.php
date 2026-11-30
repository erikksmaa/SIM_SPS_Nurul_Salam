<div>
    <x-page-header title="Kios presensi" subtitle="Tablet/HP sekolah yang menampilkan QR presensi. Pegawai memindai QR dengan HP masing-masing.">
        <x-button icon="plus" wire:click="create">Kios baru</x-button>
    </x-page-header>

    @if ($activationUrl)
        <x-card class="mb-6">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                <img data-qr="{{ $activationUrl }}" data-qr-size="200" x-data x-init="renderQr($el)" wire:key="act-{{ md5($activationUrl) }}" alt="QR link aktivasi" class="size-40 shrink-0 rounded-xl ring-1 ring-slate-100">
                <div class="min-w-0 flex-1">
                    <p class="font-display text-lg font-semibold">Link aktivasi untuk {{ $activationFor }}</p>
                    <p class="mt-1 text-sm text-slate-600">Buka link ini <strong>di perangkat kios</strong> (atau pindai QR di samping dengan kamera perangkat kios), lalu tekan <em>Aktifkan perangkat ini</em>. Berlaku 24 jam dan hanya sekali pakai.</p>
                    <div class="mt-3 flex gap-2" x-data="{ copied: false }">
                        <input type="text" readonly value="{{ $activationUrl }}" class="form-control font-mono text-xs" x-on:focus="$el.select()">
                        <x-button variant="secondary" icon="copy" x-on:click="navigator.clipboard.writeText(@js($activationUrl)); copied = true; setTimeout(() => copied = false, 2000)">
                            <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                        </x-button>
                    </div>
                    @unless (request()->isSecure() || app()->isLocal())
                        <p class="mt-3 text-xs text-amber-700">Perhatian: situs belum memakai HTTPS. Kamera & lokasi di HP pegawai tidak akan berfungsi.</p>
                    @endunless
                </div>
                <button type="button" class="btn-icon self-start" wire:click="$set('activationUrl', null)" aria-label="Tutup"><x-icon name="x" class="size-5" /></button>
            </div>
        </x-card>
    @endif

    <x-card :padding="false">
        @if ($kiosks->isEmpty())
            <x-empty icon="monitor-smartphone" title="Belum ada kios" text="Buat kios, lalu aktifkan di tablet/HP sekolah yang diletakkan di dekat pintu masuk." />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kios</th><th>Perangkat</th><th>Terakhir terlihat</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($kiosks as $k)
                            <tr wire:key="k-{{ $k->id }}">
                                <td>
                                    <p class="font-semibold">{{ $k->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $k->location ?: '—' }}</p>
                                </td>
                                <td>
                                    @if ($k->device_token_hash)
                                        <x-badge :color="$k->isOnline() ? 'emerald' : 'slate'" dot>{{ $k->isOnline() ? 'Online' : 'Terpasang' }}</x-badge>
                                    @else
                                        <x-badge color="amber">Belum diaktifkan</x-badge>
                                    @endif
                                </td>
                                <td class="text-sm text-slate-600">{{ $k->last_seen_at?->diffForHumans() ?? '—' }}</td>
                                <td>@if ($k->is_active)<x-badge color="emerald">Aktif</x-badge>@else<x-badge>Nonaktif</x-badge>@endif</td>
                                <td>
                                    <div class="flex flex-wrap justify-end gap-1">
                                        @if ($k->is_active)
                                            <x-button size="sm" variant="secondary" icon="link" wire:click="activationLink({{ $k->id }})">Link aktivasi</x-button>
                                        @endif
                                        @if ($k->device_token_hash)
                                            <x-button size="sm" variant="ghost" wire:click="revokeDevice({{ $k->id }})" wire:confirm="Cabut perangkat kios ini? Layar kios harus diaktifkan ulang.">Cabut perangkat</x-button>
                                        @endif
                                        <button type="button" class="btn-icon" wire:click="edit({{ $k->id }})" aria-label="Ubah"><x-icon name="pencil" class="size-4" /></button>
                                        <button type="button" class="btn-icon" wire:click="toggle({{ $k->id }})" aria-label="{{ $k->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" title="{{ $k->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"
                                                @if ($k->is_active) wire:confirm="Nonaktifkan kios ini? QR di layarnya langsung tidak berlaku." @endif>
                                            <x-icon name="power" @class(['size-4', 'text-rose-500' => $k->is_active])  />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah kios' : 'Kios baru'">
        <form wire:submit="save" id="kiosk-form" class="grid gap-4">
            <x-input label="Nama kios" wire:model="form.name" placeholder="Kios pintu utama" required />
            <x-input label="Lokasi" wire:model="form.location" placeholder="Ruang guru, dekat pintu masuk" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="kiosk-form" wire:target="save">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
