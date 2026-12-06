<div>
    <x-page-header title="Pengaturan sekolah" subtitle="Perubahan langsung tampil di website, kop surat, kuitansi, dan laporan." />

    <nav class="mb-6 flex gap-6 overflow-x-auto border-b border-slate-200">
        @foreach (['identitas' => 'Identitas & logo', 'website' => 'Konten website', 'kontak' => 'Kontak & media sosial', 'keuangan' => 'Pembayaran & presensi', 'penomoran' => 'Format penomoran', 'presensi_pegawai' => 'Presensi pegawai'] as $key => $label)
            <button type="button" wire:click="$set('tab', '{{ $key }}')" @class(['tab shrink-0', 'active' => $tab === $key])>{{ $label }}</button>
        @endforeach
    </nav>

    <form wire:submit="save">
        <x-card>
            <div class="grid gap-5 md:grid-cols-2">
                @if ($tab === 'identitas')
                    <div class="flex items-center gap-4 md:col-span-2">
                        @if ($logoPreview = \App\Support\UploadPreview::url($logo))<img src="{{ $logoPreview }}" class="size-16 rounded-2xl object-contain ring-1 ring-slate-100" alt="">@else<x-logo class="size-16 rounded-2xl ring-1 ring-slate-100" />@endif
                        <label class="btn btn-secondary btn-sm cursor-pointer"><x-icon name="upload" class="size-4" /> Unggah logo<input type="file" wire:model="logo" accept="image/*" class="sr-only"></label>
                        <span class="text-xs text-slate-500">PNG persegi, latar transparan, maks. 1 MB</span>
                    </div>
                @endif
                @if ($tab === 'website')
                    <x-alert type="info" class="md:col-span-2">Visi, misi, tujuan, sejarah, sambutan kepala sekolah, struktur organisasi, fasilitas, prestasi, dan mitra kini diatur di menu <strong>Website › Profil sekolah</strong> dan halaman Website lainnya.</x-alert>
                @endif
                @if ($tab === 'presensi_pegawai')
                    <x-alert type="info" class="md:col-span-2">Kamera & lokasi di HP pegawai hanya berfungsi bila situs dibuka lewat <strong>HTTPS</strong>. Geofence mempersulit presensi dari luar sekolah, tetapi lokasi palsu (fake GPS) tidak dapat dicegah sepenuhnya dari browser.</x-alert>
                @endif
                @foreach (\App\Livewire\Admin\Settings::GROUPS[$tab] as $key => $field)
                    @php [$label, $type] = $field; @endphp
                    @if ($type === 'toggle')
                        <x-checkbox wire:model="s.{{ $key }}" :label="$label" class="md:col-span-2" />
                    @elseif ($type === 'select')
                        <x-select :label="$label" wire:model.live="s.{{ $key }}" :options="$field[2]" />
                    @elseif ($type === 'textarea')
                        <x-textarea :label="$label" wire:model="s.{{ $key }}" :rows="in_array($key, ['mission', 'programs', 'facilities', 'history']) ? 5 : 3" class="md:col-span-2" />
                    @else
                        <x-input :label="$label" wire:model="s.{{ $key }}" />
                    @endif
                @endforeach
                @if ($tab === 'presensi_pegawai')
                    <div class="md:col-span-2" x-data="{ busy: false, error: null }">
                        <x-button variant="secondary" icon="map-pin" x-on:click="busy = true; error = null; navigator.geolocation ? navigator.geolocation.getCurrentPosition(p => { $wire.set('s.school_lat', p.coords.latitude.toFixed(7)); $wire.set('s.school_lng', p.coords.longitude.toFixed(7)); busy = false }, () => { error = 'Lokasi tidak didapat. Izinkan akses lokasi lalu coba lagi.'; busy = false }, { enableHighAccuracy: true, timeout: 15000 }) : (error = 'Browser tidak mendukung lokasi.', busy = false)" x-bind:disabled="busy">
                            <span x-text="busy ? 'Mengambil lokasi…' : 'Pakai lokasi saya sekarang'">Pakai lokasi saya sekarang</span>
                        </x-button>
                        <p class="form-hint">Tekan saat berada di tengah halaman sekolah. Atau salin koordinat dari Google Maps (tekan lama titik sekolah → angka seperti -6.98, 109.65).</p>
                        <p class="form-error" x-show="error" x-text="error"></p>
                        @if (filled($s['school_lat'] ?? null) && filled($s['school_lng'] ?? null))
                            <a href="https://www.google.com/maps?q={{ $s['school_lat'] }},{{ $s['school_lng'] }}" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-1 text-sm text-brand-700 underline"><x-icon name="external-link" class="size-4" /> Periksa titik di peta</a>
                        @endif
                    </div>
                @endif
            </div>
        </x-card>
        <div class="mt-6 flex justify-end"><x-button type="submit" icon="save" wire:target="save,logo">Simpan pengaturan</x-button></div>
    </form>
</div>
