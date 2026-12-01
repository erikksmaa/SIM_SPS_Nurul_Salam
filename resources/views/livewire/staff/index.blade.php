<div>
    <x-page-header title="Data pegawai" subtitle="Pendidik dan tenaga kependidikan beserta akun sistemnya.">
        @can('kartu_qr.kelola')<x-button variant="secondary" icon="qr-code" :href="route('staff.cards')">Kartu QR presensi</x-button>@endcan
        @can('pegawai.kelola')<x-button icon="plus" wire:click="create">Tambah pegawai</x-button>@endcan
    </x-page-header>

    @if ($newPassword)
        <x-alert type="success" class="mb-6">Akun dibuat. Kata sandi awal: <strong class="font-mono">{{ $newPassword }}</strong> — sampaikan ke pegawai dan minta segera menggantinya.</x-alert>
    @endif

    <x-card :padding="false">
        <x-table.toolbar :table="$table">
            @can('pegawai.ekspor')
                <x-button variant="secondary" icon="file-down" wire:click="export">Ekspor CSV</x-button>
            @endcan
        </x-table.toolbar>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <x-table.th-sort :table="$table" column="name">Nama</x-table.th-sort>
                        <th>Jabatan</th><th>Status kepegawaian</th><th>Pendidikan</th>
                        <x-table.th-sort :table="$table" column="mulai_bertugas">Mulai bertugas</x-table.th-sort>
                        <th>Akun</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($staff as $u)
                        <tr>
                            <td><div class="flex items-center gap-3"><x-avatar :name="$u->name" :src="$u->avatar_thumb_url" /><span><span class="block font-semibold">{{ $u->name }}</span><span class="text-xs text-slate-500">{{ $u->email }}</span></span></div></td>
                            <td>{{ $u->employee?->position ?? '-' }}<p class="text-xs text-slate-500">{{ $u->role_label }}</p></td>
                            <td>{{ $u->employee?->employment_status ?? '-' }}</td>
                            <td>{{ $u->employee?->education ?? '-' }}</td>
                            <td>{{ tanggal($u->employee?->joined_at, 'M Y') }}</td>
                            <td>@if ($u->is_active)<x-badge color="emerald" dot>Aktif</x-badge>@else<x-badge>Nonaktif</x-badge>@endif</td>
                            <td class="text-right">@can('pegawai.kelola')<button type="button" class="btn-icon" wire:click="edit({{ $u->id }})" aria-label="Ubah"><x-icon name="pencil" class="size-4" /></button>@endcan</td>
                        </tr>
                    @empty
                        <x-table.empty :table="$table" colspan="7" icon="users" title="Belum ada pegawai" />
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-table.footer :rows="$staff" />
    </x-card>

    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah data pegawai' : 'Pegawai baru'" max-width="max-w-3xl">
        <form wire:submit="save" id="staff-form" class="grid gap-4 sm:grid-cols-3">
            <x-input label="Nama lengkap & gelar" wire:model="form.name" class="sm:col-span-2" required />
            <x-select label="Jenis kelamin" wire:model="form.gender" :options="['L' => 'Laki-laki', 'P' => 'Perempuan']" />
            <x-input label="Email (untuk login)" type="email" wire:model="form.email" required />
            <x-input label="No. HP" wire:model="form.phone" />
            <x-select label="Peran di sistem" wire:model="form.role" :options="$roles" required />
            <x-input label="Jabatan" wire:model="form.position" required />
            <x-select label="Status kepegawaian" wire:model="form.employment_status" :options="array_combine(\App\Livewire\Staff\Index::EMPLOYMENT_STATUSES, \App\Livewire\Staff\Index::EMPLOYMENT_STATUSES)" />
            <x-input label="NIP / NUPTK" wire:model="form.nip" />
            <x-input label="Tempat lahir" wire:model="form.birth_place" />
            <x-input label="Tanggal lahir" type="date" wire:model="form.birth_date" />
            <x-input label="Pendidikan terakhir" wire:model="form.education" placeholder="S1 PG-PAUD" />
            <x-input label="Mulai bertugas" type="date" wire:model="form.joined_at" />
            <x-textarea label="Alamat" wire:model="form.address" rows="2" class="sm:col-span-2" />
            <x-textarea label="Pengalaman kerja" wire:model="form.experience" rows="3" />
            <x-textarea label="Sertifikat" wire:model="form.certificates" rows="3" />
            <x-textarea label="Riwayat pelatihan" wire:model="form.trainings" rows="3" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="staff-form" wire:target="save">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
