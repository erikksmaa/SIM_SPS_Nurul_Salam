<div>
    <x-page-header title="Data peserta didik" :subtitle="'Aktif: '.$genderCounts->sum().' anak · '.($genderCounts['L'] ?? 0).' laki-laki, '.($genderCounts['P'] ?? 0).' perempuan'">
        <x-button variant="secondary" icon="file-down" href="{{ route('exports.download', ['type' => 'students']) }}">Buku induk (CSV)</x-button>
        @can('kelola-siswa')
            <x-button icon="plus" href="{{ route('students.create') }}" wire:navigate>Tambah anak</x-button>
        @endcan
    </x-page-header>

    <x-card :padding="false">
        <x-slot:actions>
            <x-select wire:model.live="status" :options="\App\Models\Student::STATUSES" placeholder="Semua status" class="w-40" />
            <x-select wire:model.live="group" :options="$groups" placeholder="Semua kelompok" class="w-48" />
            <x-search wire:model.live.debounce.400ms="search" placeholder="Nama / NIS..." class="w-64" />
        </x-slot:actions>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Anak</th><th>NIS</th><th>Kelompok</th><th>Usia</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr>
                            <td>
                                <a href="{{ route('students.show', $student) }}" wire:navigate class="flex items-center gap-3">
                                    <x-avatar :name="$student->name" :src="$student->photo_url" />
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
                        <tr><td colspan="6"><x-empty icon="baby" title="Tidak ada data" text="Ubah filter atau tambahkan peserta didik baru." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4">{{ $students->links() }}</div>
    </x-card>
</div>
