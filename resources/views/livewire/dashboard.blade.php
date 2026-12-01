<div>
    @php
        $hour = now()->hour;
        $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
    @endphp

    {{-- Sapaan + presensi mandiri pegawai --}}
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-semibold sm:text-3xl">{{ $greeting }}, {{ strtok($user->name, ',') }}</h1>
            <p class="text-slate-500">{{ tanggal(today(), 'l, d F Y') }} · {{ $user->role_label }}</p>
        </div>
        @if ($user->primaryRole() !== 'admin')
            <div class="card flex items-center gap-4 p-3 pl-5">
                <div class="text-sm">
                    <p class="text-slate-500">Presensi saya hari ini</p>
                    <p class="font-semibold">
                        @if ($myAttendance?->check_in)
                            Datang {{ \App\Models\StaffAttendance::clock($myAttendance->check_in) }}{{ $myAttendance->check_out ? ' · Pulang '.\App\Models\StaffAttendance::clock($myAttendance->check_out) : '' }}
                            @if ($myAttendance->late_minutes)<span class="font-normal text-amber-700">· terlambat {{ $myAttendance->late_minutes }} mnt</span>@endif
                        @elseif ($myAttendance && $myAttendance->status !== 'H')
                            {{ ['I' => 'Izin', 'S' => 'Sakit', 'C' => 'Cuti', 'A' => 'Tidak hadir'][$myAttendance->status] ?? '-' }}
                        @else
                            Belum presensi
                        @endif
                    </p>
                    <a href="{{ route('staff.my-attendance') }}" wire:navigate class="text-xs font-semibold text-brand-700">Riwayat presensi</a>
                </div>
                @if (! $myAttendance?->check_out && in_array($myAttendance?->status ?? 'H', ['H', 'A'], true))
                    @if ($qrRequired)
                        <x-button icon="scan-line" :href="route('staff.scan')" :variant="$myAttendance?->check_in ? 'secondary' : 'primary'">Pindai QR</x-button>
                    @else
                        <x-button :icon="$myAttendance?->check_in ? 'log-out' : 'fingerprint'" wire:click="checkIn" :variant="$myAttendance?->check_in ? 'secondary' : 'primary'">
                            {{ $myAttendance?->check_in ? 'Presensi pulang' : 'Presensi datang' }}
                        </x-button>
                    @endif
                @endif
            </div>
        @endif
    </div>

    {{-- ================= GURU ================= --}}
    @isset($teacher)
        <div class="mb-6 grid gap-5 md:grid-cols-2">
            <x-stat label="Presensi hari ini" :value="$teacher['attendanceDone'].' / '.$teacher['students']" :hint="$teacher['attendanceDone'] < $teacher['students'] ? 'Belum lengkap' : 'Lengkap'" icon="calendar-check" :href="route('attendance.daily')" />
            <x-stat label="Izin dari wali" :value="$teacher['leaveRequests']" hint="Menunggu konfirmasi" icon="mail-question" color="langit" :href="route('attendance.leaves')" />
            <x-stat label="Kegiatan pekan ini" :value="$teacher['activitiesThisWeek']" icon="palette" color="mentari" :href="route('learning.activities')" />
            <x-stat label="Observasi bulan ini" :value="$teacher['observationsThisMonth']" icon="sparkles" color="jambu" :href="route('learning.observations')" />
        </div>

        @if ($teacher['reportsToRevise'])
            <x-alert type="warning" class="mb-6">{{ $teacher['reportsToRevise'] }} laporan perkembangan perlu direvisi. <a href="{{ route('reports.index') }}" wire:navigate class="font-semibold underline">Buka laporan</a></x-alert>
        @endif

        <div class="mb-6 grid gap-6 xl:grid-cols-[1.4fr_1fr]">
            <x-card title="Kelompok yang saya ampu" :padding="false">
                <ul class="divide-y divide-slate-100">
                    @forelse ($teacher['groups'] as $g)
                        <li class="flex flex-wrap items-center gap-3 px-5 py-4">
                            <div class="min-w-0 flex-1"><p class="font-semibold">{{ $g->name }}</p><p class="text-sm text-slate-500">{{ $g->students_count }} anak · {{ $g->room }}</p></div>
                            <a href="{{ route('attendance.daily', ['kelompok' => $g->id]) }}" wire:navigate class="btn btn-primary btn-sm">Presensi</a>
                            <a href="{{ route('learning.notes', ['kelompok' => $g->id]) }}" wire:navigate class="btn btn-secondary btn-sm">Buku penghubung</a>
                            <a href="{{ route('groups.show', $g) }}" wire:navigate class="btn btn-ghost btn-sm">Anggota</a>
                        </li>
                    @empty
                        <li><x-empty icon="users-round" title="Belum ditugaskan ke kelompok" /></li>
                    @endforelse
                </ul>
            </x-card>
            <x-card title="Belum diobservasi 2 pekan" subtitle="Agar setiap anak terpantau merata">
                <div class="flex flex-wrap gap-2">
                    @forelse ($needsObservation as $s)
                        <a href="{{ route('learning.observations', ['anak' => $s->id]) }}" wire:navigate class="inline-flex items-center gap-2 rounded-full bg-slate-50 py-1 pr-3 pl-1 text-sm ring-1 ring-slate-100 hover:ring-brand-200">
                            <x-avatar :name="$s->name" :src="$s->photo_thumb_url" size="size-6" class="text-[10px]" /> {{ $s->nickname ?: $s->name }}
                        </a>
                    @empty
                        <p class="text-sm text-slate-500">Semua anak sudah diobservasi. Barakallah!</p>
                    @endforelse
                </div>
            </x-card>
        </div>
    @endisset

    {{-- ================= KEPALA SEKOLAH / TU / ADMIN: statistik sekolah ================= --}}
    @isset($school)
        <div class="mb-6 grid gap-5 md:grid-cols-2">
            <x-stat label="Peserta didik aktif" :value="$school['students']" icon="baby" :href="route('students.index')" />
            <x-stat label="Hadir hari ini" :value="$school['present']" :hint="$school['students'] ? round($school['present'] / $school['students'] * 100).'% dari total' : null" icon="calendar-check" color="langit" />
            <x-stat label="Guru & pegawai" :value="$school['staff']" icon="id-card" color="mentari" />
            <x-stat label="Kelompok belajar" :value="$school['groups']" icon="users-round" color="jambu" />
        </div>
    @endisset

    @isset($staffToday)
        <div class="mb-6 grid gap-5 lg:grid-cols-2 2xl:grid-cols-[20rem_1fr_1fr]">
            <x-stat label="Pegawai hadir hari ini" :value="$staffToday['expected']->isEmpty() ? '—' : $staffToday['present']->count().' / '.$staffToday['expected']->count()"
                    :hint="$staffToday['expected']->isEmpty() ? 'Bukan hari kerja' : ($staffToday['on_leave']->count() ? $staffToday['on_leave']->count().' izin/sakit/cuti' : 'Semua dijadwalkan masuk')"
                    icon="fingerprint" color="langit" :href="route('staff.attendance')" />
            <x-card title="Belum presensi" :padding="false">
                <ul class="max-h-48 divide-y divide-slate-100 overflow-y-auto">
                    @forelse ($staffToday['missing'] as $u)
                        <li class="flex items-center gap-3 px-5 py-2.5 text-sm"><x-avatar :name="$u->name" :src="$u->avatar_thumb_url" size="size-7" class="text-[10px]" /> {{ $u->name }}</li>
                    @empty
                        <li class="px-5 py-4 text-sm text-slate-500">{{ $staffToday['expected']->isEmpty() ? 'Hari ini bukan hari kerja.' : 'Semua pegawai sudah presensi.' }}</li>
                    @endforelse
                </ul>
            </x-card>
            <x-card title="Terlambat" :padding="false">
                <ul class="max-h-48 divide-y divide-slate-100 overflow-y-auto">
                    @forelse ($staffToday['late'] as $r)
                        <li class="flex items-center justify-between gap-3 px-5 py-2.5 text-sm">
                            <span>{{ $r->user?->name }}</span>
                            <span class="text-amber-700">{{ \App\Models\StaffAttendance::clock($r->check_in) }} · +{{ $r->late_minutes }} mnt</span>
                        </li>
                    @empty
                        <li class="px-5 py-4 text-sm text-slate-500">Tidak ada yang terlambat.</li>
                    @endforelse
                </ul>
            </x-card>
        </div>
    @endisset

    @isset($queue)
        <div class="mb-6 grid gap-5 md:grid-cols-2 2xl:grid-cols-3">
            <x-stat label="Keputusan PPDB" :value="$queue['ppdb']" hint="Menunggu keputusan" icon="clipboard-check" color="violet" :href="route('approvals')" />
            <x-stat label="Laporan perkembangan" :value="$queue['reports']" hint="Menunggu pengesahan" icon="file-text" color="mentari" :href="route('approvals')" />
            <x-stat label="Izin & cuti pegawai" :value="$queue['leaves']" hint="Menunggu persetujuan" icon="plane" color="langit" :href="route('staff.leaves')" />
        </div>
    @endisset

    @isset($tu)
        <div class="mb-6 grid gap-5 md:grid-cols-2">
            <x-stat label="Pendaftar baru" :value="$tu['newRegistrations']" hint="Perlu diverifikasi" icon="user-plus" color="violet" :href="route('ppdb.registrations', ['status' => 'submitted'])" />
            <x-stat label="Siap diaktifkan" :value="$tu['readyToConvert']" hint="Diterima / daftar ulang" icon="user-check" :href="route('ppdb.registrations')" />
            <x-stat label="Belum punya kelompok" :value="$tu['unassigned']" icon="users-round" color="mentari" :href="route('groups.index')" />
            <x-stat label="Pesan dari website" :value="$tu['inquiries']" hint="Belum dibalas" icon="inbox" color="jambu" :href="route('cms.inquiries')" />
        </div>
    @endisset

    @isset($finance)
        <div class="mb-6 grid gap-5 md:grid-cols-2">
            <x-stat label="Pemasukan bulan ini" :value="rupiah($finance['income'])" icon="trending-up" />
            <x-stat label="Pengeluaran bulan ini" :value="rupiah($finance['expense'])" icon="trending-down" color="mentari" />
            <x-stat label="Saldo kas" :value="rupiah($finance['balance'])" icon="wallet" color="langit" :href="auth()->user()->can('kas.lihat') ? route('finance.cash') : null" />
            <x-stat label="Tunggakan" :value="rupiah($finance['arrears'])" :hint="$finance['pending'].' bukti bayar menunggu verifikasi'" icon="triangle-alert" color="rose" :href="route('finance.invoices', ['status' => 'overdue'])" />
        </div>
    @endisset

    <div class="grid gap-6 xl:grid-cols-[1.5fr_1fr] xl:gap-8">
        <div class="space-y-6">
            @isset($attendanceChart)
                <x-card title="Tren kehadiran anak" subtitle="Persentase hadir per hari sekolah">
                    <div class="h-64" x-data="chart(@js($attendanceChart))"><canvas x-ref="canvas"></canvas></div>
                </x-card>
            @endisset

            @isset($pendingPayments)
                <x-card title="Bukti transfer menunggu verifikasi" :padding="false">
                    <x-slot:actions><a href="{{ route('finance.payments') }}" wire:navigate class="text-sm font-semibold text-brand-700">Buka semua</a></x-slot:actions>
                    <ul class="divide-y divide-slate-100">
                        @forelse ($pendingPayments as $p)
                            <li class="flex items-center justify-between gap-3 px-5 py-3"><span><span class="block font-semibold">{{ $p->invoice->payer_name }}</span><span class="text-xs text-slate-500">{{ $p->invoice->title }}</span></span><span class="font-semibold">{{ rupiah($p->amount) }}</span></li>
                        @empty
                            <li class="px-5 py-6 text-sm text-slate-500">Tidak ada antrean verifikasi.</li>
                        @endforelse
                    </ul>
                </x-card>
                <x-card title="Tunggakan terlama" :padding="false">
                    <table class="table">
                        <tbody>
                            @forelse ($topArrears as $inv)
                                <tr><td><p class="font-semibold">{{ $inv->student->name }}</p><p class="text-xs text-slate-500">{{ $inv->title }}</p></td><td class="text-sm text-rose-600">{{ $inv->due_date->diffForHumans() }}</td><td class="text-right font-semibold">{{ rupiah($inv->remaining) }}</td></tr>
                            @empty
                                <tr><td class="text-sm text-slate-500">Tidak ada tunggakan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-card>
            @endisset

            @isset($latestRegistrations)
                <x-card title="Pendaftar terbaru" :padding="false">
                    <x-slot:actions><a href="{{ route('ppdb.registrations') }}" wire:navigate class="text-sm font-semibold text-brand-700">Semua pendaftar</a></x-slot:actions>
                    <ul class="divide-y divide-slate-100">
                        @forelse ($latestRegistrations as $r)
                            <li class="flex items-center justify-between gap-3 px-5 py-3">
                                <a href="{{ route('ppdb.registrations.show', $r) }}" wire:navigate class="min-w-0"><span class="block truncate font-semibold hover:text-brand-700">{{ $r->child_name }}</span><span class="text-xs text-slate-500">{{ $r->registration_number }} · {{ $r->created_at->diffForHumans() }}</span></a>
                                <x-badge :color="$r->status_color">{{ $r->status_label }}</x-badge>
                            </li>
                        @empty
                            <li class="px-5 py-6 text-sm text-slate-500">Belum ada pendaftar.</li>
                        @endforelse
                    </ul>
                </x-card>
            @endisset

            @isset($recentLogs)
                <x-card title="Aktivitas sistem terbaru" :padding="false">
                    <x-slot:actions><a href="{{ route('admin.logs') }}" wire:navigate class="text-sm font-semibold text-brand-700">Audit lengkap</a></x-slot:actions>
                    <ul class="divide-y divide-slate-100">
                        @foreach ($recentLogs as $log)
                            <li class="flex items-center gap-3 px-5 py-3 text-sm"><x-avatar :name="$log->user?->name ?? 'Sistem'" size="size-7" class="text-[10px]" /><span class="min-w-0 flex-1 truncate"><strong>{{ $log->user?->name ?? 'Sistem' }}</strong> {{ lcfirst($log->description) }}</span><span class="text-xs text-slate-400">{{ $log->created_at->diffForHumans() }}</span></li>
                        @endforeach
                    </ul>
                </x-card>
            @endisset
        </div>

        <div class="space-y-6">
            @isset($admin)
                <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2">
                    <x-stat label="Total akun" :value="$admin['users']" icon="users" :href="route('admin.users')" />
                    <x-stat label="Akun wali" :value="$admin['parents']" icon="heart-handshake" color="jambu" />
                    <x-stat label="Login hari ini" :value="$admin['logins']" icon="log-in" color="langit" />
                    <x-stat label="Nonaktif" :value="$admin['inactive']" icon="user-x" color="rose" />
                </div>
            @endisset

            @isset($groupFill)
                <x-card title="Kapasitas kelompok">
                    <ul class="space-y-4">
                        @foreach ($groupFill as $g)
                            @php $pct = $g->capacity ? min(100, round($g->students_count / $g->capacity * 100)) : 0; @endphp
                            <li>
                                <div class="flex justify-between text-sm"><span class="font-semibold">{{ $g->name }}</span><span class="text-slate-500">{{ $g->students_count }}/{{ $g->capacity }}</span></div>
                                <div class="mt-1.5 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full {{ $pct >= 100 ? 'bg-rose-500' : ($pct >= 85 ? 'bg-mentari' : 'bg-brand-500') }}" style="width: {{ $pct }}%"></div></div>
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            @endisset

            <x-card title="Agenda terdekat" :padding="false">
                <x-slot:actions><a href="{{ route('cms.events') }}" wire:navigate class="text-sm font-semibold text-brand-700 @unless(auth()->user()->can('agenda.lihat')) hidden @endunless">Kalender</a></x-slot:actions>
                <ul class="divide-y divide-slate-100">
                    @forelse ($events as $e)
                        <li class="flex gap-3 px-5 py-3">
                            <span class="w-11 shrink-0 text-center"><span class="block font-display text-lg leading-none font-semibold text-brand-700">{{ $e->start_at->format('d') }}</span><span class="text-[11px] text-slate-500">{{ $e->start_at->translatedFormat('M') }}</span></span>
                            <span class="min-w-0"><span class="block truncate text-sm font-semibold">{{ $e->title }}</span><span class="text-xs text-slate-500">{{ $e->type_label }}{{ $e->is_holiday ? '' : ' · '.$e->start_at->format('H.i') }}</span></span>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-sm text-slate-500">Belum ada agenda.</li>
                    @endforelse
                </ul>
            </x-card>
        </div>
    </div>
</div>
