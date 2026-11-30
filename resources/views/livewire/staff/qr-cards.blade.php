<div>
    <x-page-header title="Kartu QR pegawai" subtitle="Untuk pegawai tanpa smartphone: kartu dipindai di kios lewat tombol “Pindai kartu”. Kartu yang hilang segera dicabut atau diterbitkan ulang.">
        <x-button variant="secondary" icon="id-card" wire:click="issueMissing" wire:confirm="Terbitkan kartu untuk semua pegawai yang belum punya?">Terbitkan yang belum ada</x-button>
        <x-button icon="printer" :href="route('staff.cards.print', ['pegawai' => $selected ?: $staff->filter->activeQrCard->pluck('id')->all()])" target="_blank">
            {{ $selected ? 'Cetak '.count($selected).' kartu' : 'Cetak semua kartu' }}
        </x-button>
    </x-page-header>

    <x-card :padding="false">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th class="w-10"><span class="sr-only">Pilih</span></th>
                        <th>Pegawai</th><th>Jabatan</th><th>Kartu</th><th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($staff as $u)
                        <tr wire:key="c-{{ $u->id }}">
                            <td>
                                @if ($u->activeQrCard)
                                    <input type="checkbox" value="{{ $u->id }}" wire:model.live="selected" class="size-4 rounded border-slate-300 accent-brand-700" aria-label="Pilih {{ $u->name }}">
                                @endif
                            </td>
                            <td class="font-semibold">{{ $u->name }}</td>
                            <td class="text-sm text-slate-600">{{ $u->employee?->position ?? $u->role_label }}</td>
                            <td>
                                @if ($u->activeQrCard)
                                    <x-badge color="emerald">Aktif sejak {{ tanggal($u->activeQrCard->issued_at, 'd M Y') }}</x-badge>
                                @else
                                    <x-badge>Belum ada</x-badge>
                                @endif
                            </td>
                            <td>
                                <div class="flex flex-wrap justify-end gap-1">
                                    @if ($u->activeQrCard)
                                        <x-button size="sm" variant="secondary" icon="printer" :href="route('staff.cards.print', ['pegawai' => [$u->id]])" target="_blank">Cetak</x-button>
                                        <x-button size="sm" variant="ghost" icon="rotate-ccw" wire:click="issue({{ $u->id }})" wire:confirm="Terbitkan ulang kartu {{ $u->name }}? Kartu lama langsung tidak berlaku.">Terbitkan ulang</x-button>
                                        <x-button size="sm" variant="ghost" wire:click="revoke({{ $u->id }})" wire:confirm="Cabut kartu QR {{ $u->name }}?">Cabut</x-button>
                                    @else
                                        <x-button size="sm" icon="plus" wire:click="issue({{ $u->id }})">Terbitkan</x-button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
</div>
