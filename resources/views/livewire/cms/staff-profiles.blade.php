<div>
    <x-page-header title="Guru & staf (website)" subtitle="Profil publik untuk halaman Guru & staf. NIP, tanggal lahir, alamat, dan kontak tidak pernah tampil di website.">
        <x-button variant="secondary" icon="external-link" :href="route('teachers')" target="_blank">Lihat di website</x-button>
    </x-page-header>

    <x-alert type="info" class="mb-5">Tingkat (pimpinan/pendidik/tenaga kependidikan), urutan, dan tampil/sembunyi diatur di <a href="{{ route('cms.profile', ['tab' => 'struktur']) }}" wire:navigate class="font-semibold underline">Profil sekolah › Struktur organisasi</a>. Jabatan "Wali Kelas …" diambil otomatis dari data kelompok belajar.</x-alert>

    <x-card :padding="false">
        <x-table.toolbar :table="$table" />
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <x-table.th-sort :table="$table" column="nama">Pegawai</x-table.th-sort>
                        <th>Bio</th>
                        <th>Pendidikan & sertifikasi</th>
                        <th>Website</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($employees as $employee)
                        <tr wire:key="sp-{{ $employee->id }}">
                            <td>
                                <div class="flex items-center gap-3">
                                    <x-avatar :name="$employee->user->name" :src="$employee->public_photo_thumb_url" />
                                    <span class="min-w-0"><span class="block font-semibold text-tinta">{{ $employee->user->name }}</span><span class="text-xs text-slate-500">{{ $employee->position ?: $employee->user->role_label }}</span></span>
                                </div>
                            </td>
                            <td class="max-w-xs text-sm text-slate-600"><span class="line-clamp-2">{{ $employee->public_bio ?: '—' }}</span></td>
                            <td class="text-sm text-slate-600">{{ count((array) $employee->public_education) }} pendidikan · {{ count((array) $employee->public_certifications) }} sertifikasi</td>
                            <td>@if ($employee->show_on_website)<x-badge color="emerald" dot>Tampil</x-badge>@else<x-badge>Disembunyikan</x-badge>@endif</td>
                            <td class="text-right">@if ($canManage)<button type="button" class="btn-icon" wire:click="edit({{ $employee->id }})" title="Ubah profil publik"><x-icon name="pencil" class="size-4" /></button>@endif</td>
                        </tr>
                    @empty
                        <x-table.empty :table="$table" colspan="5" icon="users" title="Belum ada pegawai aktif" />
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-table.footer :rows="$employees" />
    </x-card>

    <x-modal wire:model="showForm" :title="'Profil publik: '.($editing?->user->name ?? '')" max-width="max-w-2xl">
        <form wire:submit="save" id="staff-profile-form" class="grid gap-4">
            <div class="flex items-center gap-4">
                @if ($preview = \App\Support\UploadPreview::url($photo))
                    <img src="{{ $preview }}" alt="" class="size-20 rounded-2xl object-cover">
                @elseif ($editing?->public_photo && ! ($form['remove_photo'] ?? false))
                    <img src="{{ $editing->public_photo_thumb_url }}" alt="" class="size-20 rounded-2xl object-cover">
                @else
                    <x-site.person :name="$editing?->user->name ?? '?'" size="lg" shape="square" />
                @endif
                <div class="flex-1">
                    <x-file-input label="Foto untuk website" wire:model="photo" accept="image/*" :file="$photo" hint="Foto setengah badan, latar polos. Tanpa foto → avatar inisial." />
                    @if ($editing?->public_photo)<x-checkbox wire:model.live="form.remove_photo" label="Hapus foto yang sekarang" class="mt-2" />@endif
                </div>
            </div>
            <x-textarea label="Bio singkat" wire:model="form.public_bio" rows="3" hint="1–3 kalimat tentang pengalaman & peran. Maks. 600 karakter." />
            <x-textarea label="Riwayat pendidikan (satu per baris)" wire:model="form.public_education" rows="3" placeholder="S1 PG-PAUD – Universitas … (2015)" />
            <x-textarea label="Sertifikasi & pelatihan yang boleh tampil (satu per baris)" wire:model="form.public_certifications" rows="3" hint="Data sertifikat/pelatihan di Data Pegawai tetap internal dan tidak otomatis tampil." />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="staff-profile-form" wire:target="save,photo">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
