<div>
    <x-page-header title="Pendaftar PPDB" subtitle="Verifikasi dokumen, jadwalkan observasi, dan pantau keputusan." />

    <div class="mb-5 flex gap-2 overflow-x-auto pb-1">
        <button type="button" wire:click="$set('filter.status', '')" @class(['shrink-0 rounded-full px-4 py-2 text-sm font-semibold', 'bg-brand-700 text-white' => $table->state['status'] === '', 'bg-white text-slate-600 ring-1 ring-slate-200' => $table->state['status'] !== ''])>
            Semua <span class="opacity-70">{{ $counts->sum() }}</span>
        </button>
        @foreach (\App\Models\PpdbRegistration::STATUSES as $key => [$label])
            @if ($counts[$key] ?? false)
                <button type="button" wire:click="$set('filter.status', '{{ $key }}')" @class(['shrink-0 rounded-full px-4 py-2 text-sm font-semibold', 'bg-brand-700 text-white' => $table->state['status'] === $key, 'bg-white text-slate-600 ring-1 ring-slate-200' => $table->state['status'] !== $key])>
                    {{ $label }} <span class="opacity-70">{{ $counts[$key] }}</span>
                </button>
            @endif
        @endforeach
    </div>

    <x-card :padding="false">
        <x-table.toolbar :table="$table">
            @can('ppdb.ekspor')
                <x-button variant="secondary" icon="file-down" wire:click="export">Ekspor CSV</x-button>
            @endcan
        </x-table.toolbar>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <x-table.th-sort :table="$table" column="child_name">Pendaftar</x-table.th-sort>
                        <x-table.th-sort :table="$table" column="usia">Usia</x-table.th-sort>
                        <th>Kontak</th>
                        <x-table.th-sort :table="$table" column="created_at">Tanggal daftar</x-table.th-sort>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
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
                        <x-table.empty :table="$table" colspan="6" icon="clipboard-list" title="Belum ada pendaftar" text="Pendaftar dari formulir online akan muncul di sini." />
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-table.footer :rows="$registrations" />
    </x-card>
</div>
