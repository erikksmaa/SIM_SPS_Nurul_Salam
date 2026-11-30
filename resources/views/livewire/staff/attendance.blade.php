<div>
    <x-page-header title="Presensi pegawai" subtitle="Pegawai presensi dengan memindai QR di kios. Klik sel untuk melihat detail atau mengoreksi.">
        <x-select wire:model.live="userId" class="w-52" aria-label="Filter pegawai">
            <option value="">Semua pegawai</option>
            @foreach ($allStaff as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
        </x-select>
        <x-input type="month" wire:model.live="month" class="w-44" aria-label="Bulan" />
        <x-button variant="secondary" icon="file-down" :href="route('exports.download', ['type' => 'staff-attendance', 'bulan' => $month])">Ekspor CSV</x-button>
    </x-page-header>

    <x-card :padding="false">
        <div class="table-wrap">
            <table class="table text-xs">
                <thead>
                    <tr>
                        <th class="sticky left-0 z-10 bg-slate-50">Nama</th>
                        @foreach ($days as $d)<th class="px-1 text-center" title="{{ tanggal($d, 'l, d F') }}">{{ $d->format('d') }}<span class="block font-normal text-slate-400">{{ mb_substr(\App\Models\WorkSchedule::DAYS[$d->isoWeekday()], 0, 2) }}</span></th>@endforeach
                        <th class="text-center">H</th>
                        <th class="text-center" title="Terlambat (kali / total menit)">Telat</th>
                        <th class="text-center" title="Pulang lebih awal (total menit)">Plg cepat</th>
                        <th class="text-center" title="Tanpa presensi pulang">Tnp plg</th>
                        <th class="text-center">I/S/C</th>
                        <th class="text-center">A</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($staff as $u)
                        @php
                            $rows = $records[$u->id] ?? collect();
                            $schedule = $schedules[$u->id];
                            $t = ['h' => 0, 'late' => 0, 'late_min' => 0, 'early' => 0, 'noout' => 0, 'isc' => 0, 'a' => 0];
                        @endphp
                        <tr wire:key="s-{{ $u->id }}">
                            <td class="sticky left-0 z-10 bg-white font-semibold whitespace-nowrap">{{ $u->name }}</td>
                            @foreach ($days as $d)
                                @php
                                    $key = $d->toDateString();
                                    $r = $rows[$key] ?? null;
                                    $works = $schedule?->worksOn($d);
                                    $code = $r?->status ?? ($works && ! $d->isToday() ? 'A' : '');
                                    if ($works || $r) {
                                        match (true) {
                                            $code === 'H' => $t['h']++,
                                            in_array($code, ['I', 'S', 'C'], true) => $t['isc']++,
                                            $code === 'A' => $t['a']++,
                                            default => null,
                                        };
                                    }
                                    if ($r?->late_minutes) { $t['late']++; $t['late_min'] += $r->late_minutes; }
                                    $t['early'] += $r?->early_leave_minutes ?? 0;
                                    if ($r?->no_check_out) { $t['noout']++; }
                                    $late = $code === 'H' && $r?->late_minutes > 0;
                                @endphp
                                <td class="px-1 text-center">
                                    @if (! $works && ! $r)
                                        <span class="text-slate-300">·</span>
                                    @else
                                        <button type="button" wire:click="openDetail({{ $u->id }}, '{{ $key }}')"
                                                title="{{ $r?->check_in ? 'Datang '.\App\Models\StaffAttendance::clock($r->check_in).($r->check_out ? ', pulang '.\App\Models\StaffAttendance::clock($r->check_out) : '') : '' }}{{ $late ? ' · terlambat '.$r->late_minutes.' mnt' : '' }}{{ $r?->is_manual ? ' · manual' : '' }}"
                                                @class(['relative inline-flex size-7 items-center justify-center rounded-md font-bold transition hover:ring-2 hover:ring-brand-300',
                                                    'bg-emerald-50 text-emerald-700' => $code === 'H' && ! $late,
                                                    'bg-amber-100 text-amber-800' => $late,
                                                    'bg-sky-50 text-sky-700' => in_array($code, ['I', 'C'], true),
                                                    'bg-orange-50 text-orange-700' => $code === 'S',
                                                    'bg-rose-50 text-rose-600' => $code === 'A',
                                                    'text-slate-300' => $code === ''])>
                                            {{ $code ?: '–' }}
                                            @if ($r?->is_manual)<span class="absolute -top-1 -right-1 flex size-3.5 items-center justify-center rounded-full bg-violet-600 text-[8px] text-white">M</span>@endif
                                            @if ($r?->no_check_out)<span class="absolute -bottom-1 -right-1 size-2 rounded-full bg-rose-500"></span>@endif
                                        </button>
                                    @endif
                                </td>
                            @endforeach
                            <td class="text-center font-semibold">{{ $t['h'] }}</td>
                            <td class="text-center whitespace-nowrap {{ $t['late'] ? 'text-amber-700' : '' }}">{{ $t['late'] }}× <span class="text-slate-400">/ {{ $t['late_min'] }}′</span></td>
                            <td class="text-center">{{ $t['early'] ? $t['early'].'′' : '0' }}</td>
                            <td class="text-center {{ $t['noout'] ? 'text-rose-600' : '' }}">{{ $t['noout'] }}</td>
                            <td class="text-center">{{ $t['isc'] }}</td>
                            <td class="text-center text-rose-600">{{ $t['a'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $days->count() + 7 }}"><x-empty icon="users" title="Belum ada pegawai" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="space-y-1 border-t border-slate-100 px-5 py-3 text-xs text-slate-500">
            <p>H = hadir (kuning = terlambat), I = izin, S = sakit, C = cuti, A = tanpa keterangan. <span class="inline-flex size-3.5 items-center justify-center rounded-full bg-violet-600 text-[8px] text-white">M</span> = input/koreksi manual, <span class="inline-block size-2 rounded-full bg-rose-500"></span> = tanpa presensi pulang, · = bukan hari kerja pegawai tsb. Menit (′) dihitung terhadap jam kerja masing-masing.</p>
            @if ($holidays->isNotEmpty())
                <p>Hari libur tidak dihitung: {{ $holidays->map(fn ($title, $date) => tanggal($date, 'd M').' ('.$title.')')->implode(', ') }}.</p>
            @endif
        </div>
    </x-card>

    <x-modal wire:model="showDetail" :title="$detail ? $detail['user']?->name.' — '.tanggal($detailDate, 'l, d F Y') : 'Detail presensi'" max-width="max-w-2xl">
        @if ($detail)
            @php $r = $detail['record']; @endphp
            @if ($r && ($r->check_in || $r->status !== 'H'))
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach (['check_in' => 'Datang', 'check_out' => 'Pulang'] as $prefix => $label)
                        <div class="rounded-2xl bg-slate-50 p-4 text-sm">
                            <p class="text-slate-500">{{ $label }}</p>
                            <p class="font-display text-2xl font-semibold">{{ \App\Models\StaffAttendance::clock($r->$prefix) }}</p>
                            @if ($r->$prefix)
                                <p class="mt-1 text-slate-600">{{ \App\Models\StaffAttendance::methodLabel($r->{$prefix.'_method'}) }}{{ $r->{$prefix.'_kiosk_id'} ? ' · '.($prefix === 'check_in' ? $r->checkInKiosk : $r->checkOutKiosk)?->name : '' }}</p>
                                @if ($prefix === 'check_in' && $r->late_minutes)<p class="text-amber-700">Terlambat {{ $r->late_minutes }} menit</p>@endif
                                @if ($prefix === 'check_out' && $r->early_leave_minutes)<p class="text-amber-700">Pulang lebih awal {{ $r->early_leave_minutes }} menit{{ $r->early_leave_reason ? ': '.$r->early_leave_reason : '' }}</p>@endif
                                @if ($r->{$prefix.'_lat'} !== null)
                                    <p class="mt-2 text-xs text-slate-500">
                                        @if ($r->{$prefix.'_distance'} !== null){{ number_format($r->{$prefix.'_distance'}, 0, ',', '.') }} m dari sekolah · @endif
                                        akurasi ±{{ $r->{$prefix.'_accuracy'} ?? '?' }} m ·
                                        <a href="{{ $r->mapUrl($prefix) }}" target="_blank" rel="noopener" class="text-brand-700 underline">Buka peta</a>
                                    </p>
                                    @php $lat = $r->{$prefix.'_lat'}; $lng = $r->{$prefix.'_lng'}; @endphp
                                    <iframe title="Peta lokasi {{ strtolower($label) }}" loading="lazy" class="mt-2 h-36 w-full rounded-xl ring-1 ring-slate-200"
                                            src="https://www.openstreetmap.org/export/embed.html?bbox={{ $lng - 0.003 }},{{ $lat - 0.002 }},{{ $lng + 0.003 }},{{ $lat + 0.002 }}&layer=mapnik&marker={{ $lat }},{{ $lng }}"></iframe>
                                @endif
                            @elseif ($prefix === 'check_out' && $r->no_check_out)
                                <p class="mt-1 text-rose-600">Tanpa presensi pulang</p>
                            @endif
                        </div>
                    @endforeach
                </div>
                <dl class="mt-4 grid gap-2 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Status</dt><dd class="font-semibold">{{ $r->status_label }}</dd></div>
                    @if ($r->note)<div><dt class="text-slate-500">Catatan</dt><dd>{{ $r->note }}</dd></div>@endif
                    @if ($r->is_manual)<div class="sm:col-span-2"><dt class="text-slate-500">Koreksi manual</dt><dd>{{ $r->manual_reason }} — {{ $r->recorder?->name ?? '-' }}</dd></div>@endif
                    @if ($r->ip_address)<div class="sm:col-span-2"><dt class="text-slate-500">Perangkat</dt><dd class="truncate text-xs text-slate-500">{{ $r->ip_address }} · {{ $r->user_agent }}</dd></div>@endif
                </dl>
            @else
                <x-alert type="warning">Belum ada presensi pada tanggal ini.</x-alert>
            @endif

            @if ($canCorrect)
                <form wire:submit="saveCorrection" id="correction-form" class="mt-6 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-3">
                    <p class="font-display font-semibold sm:col-span-3">Koreksi / input manual</p>
                    <x-select label="Status" wire:model.live="correction.status" :options="collect(\App\Models\StaffAttendance::STATUSES)->map(fn ($s) => $s[0])->all()" />
                    @if ($correction['status'] === 'H')
                        <x-input label="Jam datang" type="time" wire:model="correction.check_in" />
                        <x-input label="Jam pulang" type="time" wire:model="correction.check_out" />
                    @endif
                    <x-textarea label="Alasan koreksi" wire:model="correction.reason" rows="2" class="sm:col-span-3" placeholder="Mis. kios mati listrik, jam datang sesuai buku tamu" required />
                </form>
            @endif
        @endif
        <x-slot:footer>
            <x-button variant="secondary" x-on:click="open = false">Tutup</x-button>
            @if ($canCorrect)<x-button type="submit" form="correction-form" icon="save" wire:target="saveCorrection">Simpan koreksi</x-button>@endif
        </x-slot:footer>
    </x-modal>
</div>
