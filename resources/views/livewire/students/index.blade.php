<div>
    <x-page-header title="Data peserta didik" :subtitle="'Aktif: '.$genderCounts->sum().' anak · '.($genderCounts['L'] ?? 0).' laki-laki, '.($genderCounts['P'] ?? 0).' perempuan'">
        @can('peserta_didik.kelola')
            <x-button icon="plus" href="{{ route('students.create') }}" wire:navigate>Tambah anak</x-button>
        @endcan
    </x-page-header>

    <x-card :padding="false">
        <x-table.toolbar :table="$table">
            @can('peserta_didik.ekspor')
                <x-button variant="secondary" icon="file-down" wire:click="export">Ekspor CSV</x-button>
            @endcan
        </x-table.toolbar>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <x-table.th-sort :table="$table" column="name">Anak</x-table.th-sort>
                        <x-table.th-sort :table="$table" column="nis">NIS</x-table.th-sort>
                        <th>Kelompok</th>
                        <x-table.th-sort :table="$table" column="usia">Usia</x-table.th-sort>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr>
                            <td>
                                <a href="{{ route('students.show', $student) }}" wire:navigate class="flex items-center gap-3">
                                    <x-avatar :name="$student->name" :src="$student->photo_thumb_url" />
                                    <span>
                                        <span class="block font-semibold text-tinta hover:text-brand-700">{{ $student->name }}</span>
                                        <span class="text-xs text-slate-500">{{ $student->gender_label }}@if ($student->allergies) · <span class="text-rose-600">Alergi</span>@endif</span>
                                    </span>
                                </a>
                            </td>
                            <td class="font-mono text-xs">{{ $student->nis ?? '-' }}</td>
                            <td>{{ $student->classGroup?->name ?? '—' }}</td>
                            <td>{{ $student->age }}</td>
                            <td><x-badge :color="$student->status === 'aktif' ? 'emerald' : 'slate'">{{ $student->status_label }}</x-badge></td>
                            <td class="text-right"><a href="{{ route('students.show', $student) }}" wire:navigate class="btn btn-secondary btn-sm">Detail</a></td>
                        </tr>
                    @empty
                        <x-table.empty :table="$table" colspan="6" icon="baby" title="Belum ada peserta didik" text="Tambahkan peserta didik baru atau terima pendaftar PPDB." />
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-table.footer :rows="$students" />
    </x-card>
</div>
