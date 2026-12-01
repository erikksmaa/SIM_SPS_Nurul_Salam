<div>
    <x-page-header title="Laporan perkembangan" subtitle="Draf disusun otomatis, guru menyunting narasi, kepala sekolah mengesahkan, lalu terbit ke wali.">
        <x-select wire:model.live="yearId" class="w-64">@foreach ($years as $y)<option value="{{ $y->id }}">{{ $y->label }}</option>@endforeach</x-select>
        <x-select wire:model.live="groupId" class="w-48">@foreach ($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</x-select>
        @if ($canWrite)<x-button icon="wand-sparkles" wire:click="generate" wire:confirm="Siapkan draf untuk semua anak di kelompok ini? Narasi yang sudah ditulis tidak akan ditimpa.">Siapkan semua draf</x-button>@endif
    </x-page-header>

    @if ($pendingApproval->isNotEmpty())
        <x-card title="Menunggu pengesahan Anda" class="mb-6" :padding="false">
            <ul class="divide-y divide-slate-100">
                @foreach ($pendingApproval as $r)
                    <li class="flex items-center justify-between gap-3 px-5 py-3">
                        <span><span class="font-semibold">{{ $r->student->name }}</span> <span class="text-sm text-slate-500">· {{ $r->classGroup?->name }} · diajukan {{ $r->submitted_at?->diffForHumans() }}</span></span>
                        <a href="{{ route('reports.edit', $r) }}" wire:navigate class="btn btn-primary btn-sm">Tinjau</a>
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endif

    <x-card :padding="false">
        <x-table.toolbar :table="$table" />
        <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <x-table.th-sort :table="$table" column="name">Anak</x-table.th-sort>
                    <th>Status laporan</th>
                    <x-table.th-sort :table="$table" column="diperbarui">Diperbarui</x-table.th-sort>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($students as $s)
                    @php $r = $reports[$s->id] ?? null; @endphp
                    <tr>
                        <td><div class="flex items-center gap-3"><x-avatar :name="$s->name" :src="$s->photo_thumb_url" size="size-8" /><span class="font-semibold">{{ $s->name }}</span></div></td>
                        <td>@if ($r)<x-badge :color="$r->status_color">{{ $r->status_label }}</x-badge>@else<span class="text-sm text-slate-400">Belum dibuat</span>@endif</td>
                        <td class="text-sm text-slate-500">{{ $r?->updated_at?->diffForHumans() ?? '-' }}</td>
                        <td class="text-right">
                            @if ($r)
                                <a href="{{ route('reports.edit', $r) }}" wire:navigate class="btn btn-secondary btn-sm">Buka</a>
                                <a href="{{ route('reports.print', $r) }}" target="_blank" class="btn btn-ghost btn-sm"><x-icon name="printer" class="size-4" /></a>
                            @elseif ($canWrite)
                                <x-button size="sm" variant="secondary" wire:click="generate({{ $s->id }})">Buat draf</x-button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-table.empty :table="$table" colspan="4" icon="file-text" title="Tidak ada anak" />
                @endforelse
            </tbody>
        </table>
        </div>
        <x-table.footer :rows="$students" />
    </x-card>
</div>
