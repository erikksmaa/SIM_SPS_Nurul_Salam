<div>
    <x-page-header title="Tahun ajaran & semester" subtitle="Hanya satu semester yang aktif pada satu waktu.">
        <x-button icon="plus" wire:click="create">Tambah semester</x-button>
    </x-page-header>
    <x-card :padding="false">
        <table class="table">
            <thead><tr><th>Tahun ajaran</th><th>Semester</th><th>Periode</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @foreach ($years as $y)
                    <tr>
                        <td class="font-semibold">{{ $y->name }}</td>
                        <td>{{ $y->semester == 1 ? 'Ganjil' : 'Genap' }}</td>
                        <td>{{ tanggal($y->start_date, 'd M Y') }} – {{ tanggal($y->end_date, 'd M Y') }}</td>
                        <td>@if ($y->is_active)<x-badge color="emerald" dot>Aktif</x-badge>@else<x-button size="sm" variant="ghost" wire:click="activate({{ $y->id }})">Jadikan aktif</x-button>@endif</td>
                        <td class="text-right"><button type="button" class="btn-icon" wire:click="edit({{ $y->id }})"><x-icon name="pencil" class="size-4" /></button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-card>
    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah semester' : 'Semester baru'">
        <form wire:submit="save" id="year-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Tahun ajaran" wire:model="form.name" placeholder="2026/2027" />
            <x-select label="Semester" wire:model="form.semester" :options="[1 => 'Ganjil', 2 => 'Genap']" />
            <x-input label="Mulai" type="date" wire:model="form.start_date" />
            <x-input label="Selesai" type="date" wire:model="form.end_date" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="year-form" wire:target="save">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
