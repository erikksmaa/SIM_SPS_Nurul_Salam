<div>
    <x-page-header title="Presensi saya" subtitle="Presensi datang & pulang dengan memindai QR di kios sekolah.">
        <x-input type="month" wire:model.live="month" class="w-44" aria-label="Bulan" />
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-3">
        <x-card class="lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-sm text-slate-500">{{ tanggal(today(), 'l, d F Y') }}</p>
                    <p class="mt-1 font-display text-2xl font-semibold">
                        @if ($today?->check_in)
                            Datang {{ \App\Models\StaffAttendance::clock($today->check_in) }}{{ $today->check_out ? ' · Pulang '.\App\Models\StaffAttendance::clock($today->check_out) : '' }}
                        @elseif ($today)
                            {{ $today->status_label }}
                        @elseif (! $isWorkdayToday)
                            Bukan hari kerja
                        @else
                            Belum presensi
                        @endif
                    </p>
                    @if ($today?->late_minutes)<p class="mt-1 text-sm text-amber-700">Terlambat {{ $today->late_minutes }} menit</p>@endif
                    @if ($schedule)
                        <p class="mt-2 text-xs text-slate-500">{{ $schedule->name }}: {{ $schedule->days_label }}, masuk {{ \App\Models\StaffAttendance::clock($schedule->check_in_time) }} (toleransi {{ $schedule->late_tolerance_minutes }} menit), pulang {{ \App\Models\StaffAttendance::clock($schedule->check_out_time) }}</p>
                    @endif
                </div>
                @if ($isWorkdayToday && ! $today?->check_out && in_array($today?->status ?? 'H', ['H', 'A'], true))
                    <x-button icon="scan-line" :href="route('staff.scan')">Pindai QR</x-button>
                @endif
            </div>
        </x-card>

        <x-card title="Kartu QR pribadi">
            @if ($card)
                <p class="text-sm text-slate-600">Dipakai bila HP Anda tidak bisa memindai. Tunjukkan kartu ke kamera kios lewat tombol “Pindai kartu”.</p>
                <x-button variant="secondary" icon="printer" class="mt-4" :href="route('staff.cards.print', ['pegawai' => [auth()->id()]])" target="_blank">Unduh / cetak kartu</x-button>
            @else
                <p class="text-sm text-slate-600">Anda belum punya kartu QR. Minta TU menerbitkannya bila diperlukan.</p>
            @endif
        </x-card>
    </div>

    <div class="mt-5 grid grid-cols-2 gap-4 md:grid-cols-5">
        <x-stat label="Hadir" :value="$totals['present']" icon="user-check" />
        <x-stat label="Terlambat" :value="$totals['late'].'×'" :hint="$totals['late_minutes'].' menit'" icon="timer" color="mentari" />
        <x-stat label="Izin/Sakit/Cuti" :value="$totals['leave']" icon="plane" color="langit" />
        <x-stat label="Tanpa keterangan" :value="$totals['absent']" icon="user-x" color="rose" />
        <x-stat label="Hari libur" :value="$holidays->count()" icon="calendar-x" color="violet" class="col-span-2 md:col-span-1" />
    </div>

    <x-card :padding="false" class="mt-5">
        @if ($rows->isEmpty())
            <x-empty icon="calendar-check" title="Belum ada riwayat bulan ini" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Tanggal</th><th>Status</th><th>Datang</th><th>Pulang</th><th>Keterangan</th></tr></thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php $r = $row['record']; $isPast = $row['date']->lt(today()); @endphp
                            <tr wire:key="d-{{ $row['date']->toDateString() }}">
                                <td class="whitespace-nowrap font-semibold">{{ tanggal($row['date'], 'D, d M') }}</td>
                                <td>
                                    @if ($r)
                                        <x-badge :color="\App\Models\StaffAttendance::STATUSES[$r->status][1] ?? 'slate'">{{ $r->status_label }}</x-badge>
                                        @if ($r->is_manual)<x-badge color="violet" class="ml-1" title="{{ $r->manual_reason }}">Manual</x-badge>@endif
                                    @elseif ($isPast)
                                        <x-badge color="rose">Belum tercatat</x-badge>
                                    @else
                                        <span class="text-sm text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-sm">
                                    {{ \App\Models\StaffAttendance::clock($r?->check_in) }}
                                    @if ($r?->late_minutes)<span class="text-amber-700">(+{{ $r->late_minutes }} mnt)</span>@endif
                                    @if ($r?->check_in_method)<span class="block text-xs text-slate-400">{{ \App\Models\StaffAttendance::methodLabel($r->check_in_method) }}</span>@endif
                                </td>
                                <td class="whitespace-nowrap text-sm">
                                    {{ \App\Models\StaffAttendance::clock($r?->check_out) }}
                                    @if ($r?->early_leave_minutes)<span class="text-amber-700">(−{{ $r->early_leave_minutes }} mnt)</span>@endif
                                    @if ($r?->no_check_out)<span class="block text-xs text-rose-600">Tanpa presensi pulang</span>@elseif ($r?->check_out_method)<span class="block text-xs text-slate-400">{{ \App\Models\StaffAttendance::methodLabel($r->check_out_method) }}</span>@endif
                                </td>
                                <td class="text-sm text-slate-600">{{ $r?->early_leave_reason ?? $r?->note ?? ($holidays[$row['date']->toDateString()] ?? '') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</div>
