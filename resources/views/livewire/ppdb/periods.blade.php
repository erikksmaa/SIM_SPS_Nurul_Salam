<div>
    <x-page-header title="Periode PPDB" subtitle="Atur gelombang, kuota, biaya, dan batas usia. Periode aktif otomatis tampil di website.">
        <x-button icon="plus" wire:click="create">Tambah periode</x-button>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-2">
        @forelse ($periods as $period)
            <div class="card p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-display text-lg font-semibold">{{ $period->name }}</p>
                        <p class="text-sm text-slate-500">{{ tanggal($period->start_date) }} – {{ tanggal($period->end_date) }}</p>
                    </div>
                    @if ($period->is_open)
                        <x-badge color="emerald" dot>Sedang dibuka</x-badge>
                    @elseif ($period->is_active)
                        <x-badge color="amber">Aktif, di luar jadwal</x-badge>
                    @else
                        <x-badge>Nonaktif</x-badge>
                    @endif
                </div>
                <dl class="mt-5 grid grid-cols-3 gap-4">
                    <x-info label="Pendaftar">{{ $period->registrations_count }}</x-info>
                    <x-info label="Sisa kuota">{{ $period->remaining_quota }} / {{ $period->quota }}</x-info>
                    <x-info label="Usia">{{ $period->min_age_months }}–{{ $period->max_age_months }} bln</x-info>
                    <x-info label="Pendaftaran">{{ rupiah($period->registration_fee) }}</x-info>
                    <x-info label="Daftar ulang">{{ rupiah($period->reenrollment_fee) }}</x-info>
                </dl>
                <div class="mt-5 flex gap-2 border-t border-slate-100 pt-4">
                    <x-button variant="secondary" size="sm" icon="pencil" wire:click="edit({{ $period->id }})">Ubah</x-button>
                    <x-button variant="ghost" size="sm" href="{{ route('ppdb.registrations', ['periode' => $period->id]) }}" wire:navigate>Lihat pendaftar</x-button>
                    <button type="button" class="btn-icon ml-auto hover:text-rose-600" wire:click="delete({{ $period->id }})" wire:confirm="Hapus periode ini?" aria-label="Hapus"><x-icon name="trash-2" class="size-4" /></button>
                </div>
            </div>
        @empty
            <x-card class="lg:col-span-2"><x-empty icon="calendar-range" title="Belum ada periode PPDB" text="Buat periode agar formulir pendaftaran online bisa diakses calon wali." /></x-card>
        @endforelse
    </div>

    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah periode' : 'Periode baru'" max-width="max-w-2xl">
        <form wire:submit="save" id="period-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Nama periode" wire:model="form.name" placeholder="PPDB 2027/2028 Gelombang 1" class="sm:col-span-2" required />
            <x-input label="Tahun ajaran" wire:model="form.academic_year" placeholder="2027/2028" required />
            <x-input label="Gelombang" wire:model="form.wave" required />
            <x-input label="Tanggal buka" type="date" wire:model="form.start_date" required />
            <x-input label="Tanggal tutup" type="date" wire:model="form.end_date" required />
            <x-input label="Kuota" type="number" wire:model="form.quota" required />
            <div class="grid grid-cols-2 gap-3">
                <x-input label="Usia min (bln)" type="number" wire:model="form.min_age_months" />
                <x-input label="Usia maks (bln)" type="number" wire:model="form.max_age_months" />
            </div>
            <x-input label="Biaya pendaftaran" type="number" prefix="Rp" wire:model="form.registration_fee" />
            <x-input label="Biaya daftar ulang" type="number" prefix="Rp" wire:model="form.reenrollment_fee" />
            <x-textarea label="Persyaratan" wire:model="form.requirements" rows="4" hint="Satu persyaratan per baris" class="sm:col-span-2" />
            <x-textarea label="Deskripsi singkat" wire:model="form.description" rows="2" class="sm:col-span-2" />
            <x-checkbox wire:model="form.is_active" label="Aktifkan periode" description="Formulir terbuka otomatis sesuai tanggal buka–tutup" class="sm:col-span-2" />
        </form>
        <x-slot:footer>
            <x-button variant="secondary" x-on:click="open = false">Batal</x-button>
            <x-button type="submit" form="period-form" wire:target="save">Simpan</x-button>
        </x-slot:footer>
    </x-modal>
</div>
