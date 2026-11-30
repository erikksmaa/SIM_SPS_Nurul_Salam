<div>
    <x-page-header title="Izin & cuti" subtitle="Ajukan izin, sakit, atau cuti. Kepala sekolah menyetujui, TU menyiapkan pengganti.">
        <x-button icon="plus" wire:click="create">Ajukan izin / cuti</x-button>
    </x-page-header>

    @if ($canSeeAll)
        <x-card title="Menunggu persetujuan" class="mb-6" :padding="false">
            <ul class="divide-y divide-slate-100">
                @forelse ($pending as $leave)
                    <li class="grid gap-4 px-5 py-4 lg:grid-cols-[1fr_auto]" wire:key="p-{{ $leave->id }}">
                        <div class="flex gap-3">
                            <x-avatar :name="$leave->user->name" />
                            <div>
                                <p class="font-semibold">{{ $leave->user->name }} <x-badge color="amber">{{ \App\Models\StaffLeave::TYPES[$leave->type] }} · {{ $leave->days }} hari</x-badge></p>
                                <p class="text-sm text-slate-500">{{ tanggal($leave->start_date) }} – {{ tanggal($leave->end_date) }}</p>
                                <p class="mt-1 text-sm">{{ $leave->reason }}</p>
                            </div>
                        </div>
                        @can('setujui')
                            @if ($leave->user_id !== auth()->id())
                                <div class="flex flex-wrap items-end gap-2">
                                    <x-select wire:model="substitutes.{{ $leave->id }}" :options="$teachers" placeholder="Guru pengganti" class="w-44" />
                                    <x-input wire:model="notes.{{ $leave->id }}" placeholder="Catatan" class="w-44" />
                                    <x-button size="sm" wire:click="decide({{ $leave->id }}, 'approved')">Setujui</x-button>
                                    <x-button size="sm" variant="secondary" wire:click="decide({{ $leave->id }}, 'rejected')">Tolak</x-button>
                                </div>
                            @endif
                        @endcan
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-slate-500">Tidak ada pengajuan yang menunggu.</li>
                @endforelse
            </ul>
        </x-card>
    @endif

    <div class="grid gap-6 xl:grid-cols-2">
        <x-card title="Pengajuan saya" :padding="false">
            <table class="table">
                <tbody>
                    @forelse ($mine as $leave)
                        <tr>
                            <td><p class="font-semibold">{{ \App\Models\StaffLeave::TYPES[$leave->type] }} · {{ $leave->days }} hari</p><p class="text-xs text-slate-500">{{ tanggal($leave->start_date, 'd M') }} – {{ tanggal($leave->end_date, 'd M Y') }}</p></td>
                            <td class="text-sm">{{ \Illuminate\Support\Str::limit($leave->reason, 50) }}</td>
                            <td class="text-right"><x-badge :color="\App\Models\StaffLeave::STATUSES[$leave->status][1]">{{ \App\Models\StaffLeave::STATUSES[$leave->status][0] }}</x-badge></td>
                        </tr>
                    @empty
                        <tr><td><x-empty icon="plane" title="Belum pernah mengajukan" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-card>
        @if ($canSeeAll)
            <x-card title="Riwayat keputusan" :padding="false">
                <table class="table">
                    <tbody>
                        @forelse ($recent as $leave)
                            <tr>
                                <td><p class="font-semibold">{{ $leave->user->name }}</p><p class="text-xs text-slate-500">{{ \App\Models\StaffLeave::TYPES[$leave->type] }} · {{ tanggal($leave->start_date, 'd M') }}–{{ tanggal($leave->end_date, 'd M') }}</p></td>
                                <td class="text-sm">@if ($leave->substitute)Pengganti: {{ $leave->substitute->name }}@endif</td>
                                <td class="text-right"><x-badge :color="\App\Models\StaffLeave::STATUSES[$leave->status][1]">{{ \App\Models\StaffLeave::STATUSES[$leave->status][0] }}</x-badge></td>
                            </tr>
                        @empty
                            <tr><td class="text-sm text-slate-500">Belum ada riwayat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-card>
        @endif
    </div>

    <x-modal wire:model="showForm" title="Ajukan izin / cuti">
        <form wire:submit="save" id="leave-form" class="grid gap-4 sm:grid-cols-2">
            <x-select label="Jenis" wire:model="form.type" :options="\App\Models\StaffLeave::TYPES" class="sm:col-span-2" />
            <x-input label="Mulai" type="date" wire:model="form.start_date" />
            <x-input label="Sampai" type="date" wire:model="form.end_date" />
            <x-textarea label="Alasan" wire:model="form.reason" rows="3" class="sm:col-span-2" />
            <x-file-input label="Lampiran (surat dokter, dll.)" wire:model="attachment" class="sm:col-span-2" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="leave-form" wire:target="save">Kirim pengajuan</x-button></x-slot:footer>
    </x-modal>
</div>
