<div>
    <x-page-header title="Jenis biaya" subtitle="Nominal standar dipakai sebagai nilai awal saat membuat tagihan. SPP bulanan terbit otomatis tiap tanggal 1.">
        <x-button icon="plus" wire:click="create">Jenis biaya baru</x-button>
    </x-page-header>
    <x-card :padding="false">
        <table class="table">
            <thead><tr><th>Kode</th><th>Nama</th><th class="text-right">Nominal standar</th><th>Sifat</th><th>Dipakai</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @foreach ($types as $t)
                    <tr>
                        <td class="font-mono text-xs">{{ $t->code }}</td>
                        <td class="font-semibold">{{ $t->name }}</td>
                        <td class="text-right">{{ rupiah($t->default_amount) }}</td>
                        <td>{{ $t->is_monthly ? 'Bulanan' : 'Sekali bayar' }}</td>
                        <td>{{ $t->invoices_count }} tagihan</td>
                        <td>@if ($t->is_active)<x-badge color="emerald">Aktif</x-badge>@else<x-badge>Nonaktif</x-badge>@endif</td>
                        <td class="text-right"><button type="button" class="btn-icon" wire:click="edit({{ $t->id }})"><x-icon name="pencil" class="size-4" /></button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-card>
    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah jenis biaya' : 'Jenis biaya baru'">
        <form wire:submit="save" id="fee-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Nama" wire:model="form.name" class="sm:col-span-2" />
            <x-input label="Kode" wire:model="form.code" placeholder="Otomatis dari nama" />
            <x-input label="Nominal standar" type="number" prefix="Rp" wire:model="form.default_amount" />
            <x-textarea label="Keterangan" wire:model="form.description" rows="2" class="sm:col-span-2" />
            <x-checkbox wire:model="form.is_monthly" label="Tagihan bulanan" />
            <x-checkbox wire:model="form.is_active" label="Aktif" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="fee-form" wire:target="save">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
