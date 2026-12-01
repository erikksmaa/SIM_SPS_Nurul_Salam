<div>
    <x-page-header title="Audit aktivitas" subtitle="Setiap perubahan data penting tercatat otomatis dan tidak dapat diubah." />
    <x-card :padding="false">
        <x-table.toolbar :table="$table" />
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <x-table.th-sort :table="$table" column="created_at">Waktu</x-table.th-sort>
                        <th>Pengguna</th><th>Aktivitas</th><th>IP</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr wire:key="log-{{ $log->id }}">
                            <td class="text-sm whitespace-nowrap">{{ $log->created_at->translatedFormat('d M Y H.i') }}</td>
                            <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                            <td><x-badge :color="['created' => 'emerald', 'updated' => 'sky', 'deleted' => 'rose', 'approved' => 'violet', 'rejected' => 'orange', 'verified' => 'teal'][$log->action] ?? 'slate'">{{ \App\Models\ActivityLog::ACTION_LABELS[$log->action] ?? $log->action }}</x-badge> <span class="text-sm">{{ $log->description }}</span></td>
                            <td class="font-mono text-xs text-slate-500">{{ $log->ip_address }}</td>
                            <td class="text-right">@if ($log->properties)<button type="button" class="btn btn-ghost btn-sm" wire:click="$set('detailId', {{ $detailId === $log->id ? 'null' : $log->id }})">Detail</button>@endif</td>
                        </tr>
                        @if ($detailId === $log->id && $log->properties)
                            <tr><td colspan="5" class="bg-slate-50"><pre class="overflow-x-auto text-xs">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></td></tr>
                        @endif
                    @empty
                        <x-table.empty :table="$table" colspan="5" icon="history" title="Belum ada aktivitas" />
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-table.footer :rows="$logs" />
    </x-card>
</div>
