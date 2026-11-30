<div>
    <x-page-header title="Pendaftar PPDB" subtitle="Verifikasi dokumen, jadwalkan observasi, dan pantau keputusan.">
        <x-button variant="secondary" icon="file-down" href="{{ route('exports.download', ['type' => 'ppdb']) }}">Ekspor CSV</x-button>
    </x-page-header>

    <div class="mb-5 flex gap-2 overflow-x-auto pb-1">
        <button type="button" wire:click="$set('status', '')" @class(['shrink-0 rounded-full px-4 py-2 text-sm font-semibold', 'bg-brand-700 text-white' => $status === '', 'bg-white text-slate-600 ring-1 ring-slate-200' => $status !== ''])>
            Semua <span class="opacity-70">{{ $counts->sum() }}</span>
        </button>
        @foreach (\App\Models\PpdbRegistration::STATUSES as $key => [$label])
            @if ($counts[$key] ?? false)
                <button type="button" wire:click="$set('status', '{{ $key }}')" @class(['shrink-0 rounded-full px-4 py-2 text-sm font-semibold', 'bg-brand-700 text-white' => $status === $key, 'bg-white text-slate-600 ring-1 ring-slate-200' => $status !== $key])>
                    {{ $label }} <span class="opacity-70">{{ $counts[$key] }}</span>
                </button>
            @endif
        @endforeach
    </div>

    <x-card :padding="false">
        <x-slot:actions>
            <x-select wire:model.live="period" :options="$periods" placeholder="Semua periode" class="w-56" />
            <x-search wire:model.live.debounce.400ms="search" placeholder="Nama / nomor..." class="w-64" />
        </x-slot:actions>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Pendaftar</th><th>Usia</th><th>Kontak</th><th>Tanggal daftar</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($registrations as $reg)
                        <tr>
                            <td>
                                <a href="{{ route('ppdb.registrations.show', $reg) }}" wire:navigate class="font-semibold text-tinta hover:text-brand-700">{{ $reg->child_name }}</a>
                                <p class="text-xs text-slate-500">{{ $reg->registration_number }} · {{ $reg->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</p>
                            </td>
                            <td>{{ umur($reg->birth_date) }}</td>
                            <td><p>{{ $reg->mother_name ?: $reg->father_name }}</p><p class="text-xs text-slate-500">{{ $reg->contact_phone }}</p></td>
                            <td>{{ tanggal($reg->created_at, 'd M Y') }}</td>
                            <td><x-badge :color="$reg->status_color">{{ $reg->status_label }}</x-badge></td>
                            <td class="text-right"><a href="{{ route('ppdb.registrations.show', $reg) }}" wire:navigate class="btn btn-secondary btn-sm">Periksa</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty icon="clipboard-list" title="Belum ada pendaftar" text="Pendaftar dari formulir online akan muncul di sini." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4">{{ $registrations->links() }}</div>
    </x-card>
</div>
