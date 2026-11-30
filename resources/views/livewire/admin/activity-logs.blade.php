<div>
    <x-page-header title="Audit aktivitas" subtitle="Setiap perubahan data penting tercatat otomatis dan tidak dapat diubah." />
    <x-card :padding="false">
        <x-slot:actions>
            <x-select wire:model.live="action" :options="\App\Models\ActivityLog::ACTION_LABELS" placeholder="Semua aksi" class="w-40" />
            <x-select wire:model.live="userId" :options="$users" placeholder="Semua pengguna" class="w-48" />
            <x-input type="date" wire:model.live="date" class="w-44" />
        </x-slot:actions>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>IP</th><th></th></tr></thead>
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
                        <tr><td colspan="5"><x-empty icon="history" title="Belum ada aktivitas" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4">{{ $logs->links() }}</div>
    </x-card>
</div>
