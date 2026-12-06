<div>
    <x-page-header title="Profil sekolah" subtitle="Isi halaman Profil di website: identitas, visi misi, sejarah, dan struktur organisasi.">
        <x-button variant="secondary" icon="external-link" :href="route('profile.history')" target="_blank">Lihat di website</x-button>
    </x-page-header>

    <nav class="mb-6 flex gap-6 overflow-x-auto border-b border-slate-200">
        @foreach (\App\Livewire\Cms\SchoolProfile::TABS as $key => $label)
            <button type="button" wire:click="$set('tab', '{{ $key }}')" @class(['tab shrink-0', 'active' => $tab === $key])>{{ $label }}</button>
        @endforeach
    </nav>

    @if ($tab === 'identitas')
        <form wire:submit="saveIdentity" class="grid gap-6 xl:grid-cols-[1fr_1fr]">
            <x-card title="Identitas & akreditasi" subtitle="Nama, NPSN, alamat, dan kontak diatur di Sistem › Pengaturan.">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input label="Yayasan / lembaga penaung" wire:model="fields.foundation" class="sm:col-span-2" />
                    <x-input label="Kurikulum" wire:model="fields.curriculum" placeholder="mis. Kurikulum Merdeka PAUD" />
                    <x-input label="Izin operasional" wire:model="fields.operational_permit" placeholder="Nomor & tahun izin" />
                    <x-input label="Peringkat akreditasi" wire:model="fields.accreditation_grade" placeholder="mis. A atau B" />
                    <x-input label="Predikat" wire:model="fields.accreditation_predicate" placeholder="mis. Baik / Unggul" />
                    <x-input label="Lembaga pemberi akreditasi" wire:model="fields.accreditation_body" />
                    <x-input label="Tahun akreditasi" type="number" wire:model="fields.accreditation_year" />
                </div>
            </x-card>
            <x-card title="Legalitas sekolah" subtitle="Akta, SK, izin operasional, NPSN — satu dokumen per baris.">
                @include('livewire.cms.partials.list-editor', ['list' => 'legalities', 'label' => 'Dokumen legalitas', 'placeholder' => 'mis. SK Izin Operasional No. … Tahun …', 'items' => $lists['legalities']])
            </x-card>
            @if ($canManage)<div class="xl:col-span-2"><x-button type="submit" icon="save" wire:target="saveIdentity">Simpan identitas & legalitas</x-button></div>@endif
        </form>
    @elseif ($tab === 'visi')
        <form wire:submit="saveVision" class="grid gap-6 xl:grid-cols-2">
            <x-card title="Visi & motto" class="xl:col-span-2">
                <div class="grid gap-4 md:grid-cols-[2fr_1fr]">
                    <x-textarea label="Visi" wire:model="fields.vision" rows="3" :disabled="! $canManage" />
                    <x-input label="Motto" wire:model="fields.motto" placeholder="Kalimat singkat, tampil juga di bawah judul Profil" :disabled="! $canManage" />
                </div>
            </x-card>
            <x-card title="Misi">
                @include('livewire.cms.partials.list-editor', ['list' => 'mission', 'label' => 'Butir misi', 'placeholder' => 'Satu butir misi', 'items' => $lists['mission']])
            </x-card>
            <x-card title="Tujuan sekolah">
                @include('livewire.cms.partials.list-editor', ['list' => 'goals', 'label' => 'Butir tujuan', 'placeholder' => 'Satu tujuan', 'items' => $lists['goals']])
            </x-card>
            <x-card title="Nilai-nilai sekolah" subtitle="Huruf pertama nama nilai tampil di kotak berwarna.">
                <ol class="space-y-3">
                    @foreach ($values as $index => $value)
                        <li class="grid gap-2 rounded-2xl bg-slate-50 p-3 sm:grid-cols-[10rem_1fr_auto]" wire:key="value-{{ $index }}">
                            <input type="text" wire:model="values.{{ $index }}.title" placeholder="Nama nilai" class="form-control" aria-label="Nama nilai {{ $index + 1 }}" @disabled(! $canManage)>
                            <input type="text" wire:model="values.{{ $index }}.description" placeholder="Penjelasan singkat" class="form-control" aria-label="Penjelasan nilai {{ $index + 1 }}" @disabled(! $canManage)>
                            @if ($canManage)
                                <span class="flex">
                                    <button type="button" class="btn-icon size-8" wire:click="moveItem('values', {{ $index }}, -1)" @disabled($loop->first) aria-label="Naikkan"><x-icon name="chevron-up" class="size-4" /></button>
                                    <button type="button" class="btn-icon size-8" wire:click="moveItem('values', {{ $index }}, 1)" @disabled($loop->last) aria-label="Turunkan"><x-icon name="chevron-down" class="size-4" /></button>
                                    <button type="button" class="btn-icon size-8 hover:text-rose-600" wire:click="removeItem('values', {{ $index }})" aria-label="Hapus nilai"><x-icon name="x" class="size-4" /></button>
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ol>
                @if ($canManage)<button type="button" wire:click="addItem('values')" class="mt-2 inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:underline"><x-icon name="plus" class="size-4" /> Tambah nilai</button>@endif
            </x-card>
            <x-card title="Budaya sekolah">
                @include('livewire.cms.partials.list-editor', ['list' => 'cultures', 'label' => 'Kebiasaan / budaya', 'placeholder' => 'mis. Cuci tangan sebelum makan', 'items' => $lists['cultures']])
            </x-card>
            @if ($canManage)<div class="xl:col-span-2"><x-button type="submit" icon="save" wire:target="saveVision">Simpan visi, misi & nilai</x-button></div>@endif
        </form>
    @elseif ($tab === 'sejarah')
        <form wire:submit="saveHistory" class="grid gap-6 xl:grid-cols-[1.4fr_1fr]">
            <x-card title="Sejarah berdirinya">
                <x-textarea wire:model="fields.history" rows="14" :disabled="! $canManage" hint="Pisahkan paragraf dengan baris kosong. Format: **tebal**, *miring*, ## Subjudul, - daftar. Kode HTML dibuang otomatis." />
            </x-card>
            <x-card title="Sambutan kepala sekolah" subtitle="Tampil di beranda bersama foto profil kepala sekolah.">
                <x-textarea wire:model="fields.headmaster_message" rows="10" :disabled="! $canManage" />
            </x-card>
            @if ($canManage)<div class="xl:col-span-2"><x-button type="submit" icon="save" wire:target="saveHistory">Simpan sejarah & sambutan</x-button></div>@endif
        </form>
    @else
        <form wire:submit="saveStructure">
            <x-card :padding="false" title="Bagan struktur organisasi" subtitle="Tingkat “Otomatis” mengikuti peran: kepala sekolah → Pimpinan, guru → Pendidik, lainnya → Tenaga kependidikan. Di website hanya nama, jabatan, dan foto profil yang tampil.">
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Pegawai</th><th>Jabatan</th><th>Tingkat</th><th class="w-28">Urutan</th><th>Tampil di website</th></tr></thead>
                        <tbody>
                            @forelse ($employees as $employee)
                                <tr wire:key="e-{{ $employee->id }}">
                                    <td><div class="flex items-center gap-3"><x-avatar :name="$employee->user->name" :src="$employee->user->avatar_thumb_url" size="size-9" /><span class="font-semibold text-tinta">{{ $employee->user->name }}</span></div></td>
                                    <td class="text-sm text-slate-600">{{ $employee->position ?: $employee->user->role_label }}</td>
                                    <td>
                                        <select wire:model="structure.{{ $employee->id }}.level" class="form-control py-2" aria-label="Tingkat {{ $employee->user->name }}" @disabled(! $canManage)>
                                            <option value="">Otomatis ({{ \App\Models\Employee::ORG_LEVELS[$employee->orgLevel()] }})</option>
                                            @foreach (\App\Models\Employee::ORG_LEVELS as $level => $label)<option value="{{ $level }}">{{ $label }}</option>@endforeach
                                        </select>
                                    </td>
                                    <td><input type="number" min="0" wire:model="structure.{{ $employee->id }}.order" class="form-control py-2" aria-label="Urutan {{ $employee->user->name }}" @disabled(! $canManage)></td>
                                    <td><input type="checkbox" wire:model="structure.{{ $employee->id }}.show" class="size-4 accent-brand-700" aria-label="Tampilkan {{ $employee->user->name }}" @disabled(! $canManage)></td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><x-empty icon="users" title="Belum ada data pegawai aktif" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($canManage && $employees->isNotEmpty())
                    <div class="border-t border-slate-100 px-5 py-4"><x-button type="submit" icon="save" wire:target="saveStructure">Simpan struktur</x-button></div>
                @endif
            </x-card>
        </form>
    @endif
</div>
