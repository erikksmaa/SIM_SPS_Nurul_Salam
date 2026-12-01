<div>
    <x-page-header :title="$student->name" :back="route('students.index')">
        @can('peserta_didik.kelola')
            <x-button variant="secondary" icon="repeat" wire:click="openStatus">Ubah status</x-button>
            <x-button icon="pencil" href="{{ route('students.edit', $student) }}" wire:navigate>Ubah data</x-button>
        @endcan
    </x-page-header>

    {{-- Ringkasan profil --}}
    <div class="card mb-6 flex flex-wrap items-center gap-5 p-5">
        <x-avatar :name="$student->name" :src="$student->photo_thumb_url" size="size-20 text-xl" />
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <p class="font-display text-xl font-semibold">{{ $student->nickname ?: $student->name }}</p>
                <x-badge :color="$student->status === 'aktif' ? 'emerald' : 'slate'">{{ $student->status_label }}</x-badge>
                @if ($student->allergies)<x-badge color="rose"><x-icon name="triangle-alert" class="size-3" /> Alergi: {{ $student->allergies }}</x-badge>@endif
            </div>
            <p class="mt-1 text-sm text-slate-500">NIS {{ $student->nis ?? '-' }} · {{ $student->gender_label }} · {{ $student->age }} · {{ $student->classGroup?->name ?? 'Belum ada kelompok' }}</p>
        </div>
        @if ($student->classGroup?->homeroomTeacher)
            <div class="text-right text-sm"><p class="text-slate-500">Guru kelompok</p><p class="font-semibold">{{ $student->classGroup->homeroomTeacher->name }}</p></div>
        @endif
    </div>

    <nav class="mb-6 flex gap-6 overflow-x-auto border-b border-slate-200">
        @foreach (['biodata' => 'Biodata & keluarga', 'kesehatan' => 'Kesehatan & pertumbuhan', 'kehadiran' => 'Kehadiran', 'perkembangan' => 'Perkembangan', 'keuangan' => 'Tagihan', 'riwayat' => 'Riwayat kelompok'] as $key => $label)
            @if ($key !== 'keuangan' || auth()->user()->can('tagihan.lihat'))
                <button type="button" wire:click="$set('tab', '{{ $key }}')" @class(['tab shrink-0', 'active' => $tab === $key])>{{ $label }}</button>
            @endif
        @endforeach
    </nav>

    <div wire:loading.class="opacity-50" wire:target="tab" class="transition-opacity">
        @if ($tab === 'biodata')
            <div class="grid gap-6 xl:grid-cols-[1fr_400px]">
                <x-card title="Biodata">
                    <dl class="grid gap-5 sm:grid-cols-3">
                        <x-info label="Nama lengkap">{{ $student->name }}</x-info>
                        <x-info label="Tempat, tanggal lahir">{{ $student->birth_place }}, {{ tanggal($student->birth_date) }}</x-info>
                        <x-info label="Agama">{{ $student->religion }}</x-info>
                        <x-info label="NIK">{{ $student->nik }}</x-info>
                        <x-info label="NISN">{{ $student->nisn }}</x-info>
                        <x-info label="Anak ke-">{{ $student->child_order }}</x-info>
                        <x-info label="Tanggal masuk">{{ tanggal($student->enrolled_at) }}</x-info>
                        <x-info label="Izin publikasi foto">{{ $student->photo_consent ? 'Diizinkan' : 'Tidak diizinkan' }}</x-info>
                        @if ($student->left_at)<x-info label="Keluar">{{ tanggal($student->left_at) }} — {{ $student->left_reason }}</x-info>@endif
                        <x-info label="Alamat" class="sm:col-span-3">{{ $student->address }}</x-info>
                    </dl>
                </x-card>
                <x-card title="Orang tua & wali" :padding="false">
                    <ul class="divide-y divide-slate-100">
                        @forelse ($student->guardians as $g)
                            <li class="flex items-start gap-3 px-5 py-4">
                                <x-avatar :name="$g->name" />
                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold">{{ $g->name }} <span class="font-normal text-slate-500">· {{ $g->relation_label }}</span></p>
                                    <p class="text-sm text-slate-500">{{ $g->phone ?? '-' }} @if ($g->occupation)· {{ $g->occupation }}@endif</p>
                                    @if ($g->user)<x-badge color="brand" class="mt-1.5"><x-icon name="key-round" class="size-3" /> Akun portal: {{ $g->user->email }}</x-badge>@endif
                                </div>
                                @if ($g->pivot->is_primary)<x-badge color="amber">Utama</x-badge>@endif
                            </li>
                        @empty
                            <li class="px-5 py-6 text-sm text-slate-500">Belum ada data wali.</li>
                        @endforelse
                    </ul>
                    <div class="border-t border-slate-100 px-5 py-4 text-sm">
                        <p class="text-slate-500">Kontak darurat</p>
                        <p class="font-semibold">{{ $student->emergency_contact_name ?? '-' }} · {{ $student->emergency_contact_phone ?? '-' }}</p>
                    </div>
                </x-card>
            </div>
        @elseif ($tab === 'kesehatan')
            <div class="grid gap-6 xl:grid-cols-[1fr_380px]">
                <x-card title="Grafik pertumbuhan" subtitle="Berat dan tinggi badan dari waktu ke waktu">
                    <x-slot:actions>@if ($canManageHealth)<x-button size="sm" icon="plus" wire:click="openGrowth">Catat pengukuran</x-button>@endif</x-slot:actions>
                    @if ($growthRecords->isEmpty())
                        <x-empty icon="ruler" title="Belum ada pengukuran" />
                    @else
                        <div class="h-72" wire:key="growth-{{ $growthRecords->count() }}" x-data="chart(@js($chart))"><canvas x-ref="canvas"></canvas></div>
                        <div class="table-wrap mt-5">
                            <table class="table">
                                <thead><tr><th>Tanggal</th><th>Berat</th><th>Tinggi</th><th>Lingkar kepala</th><th>Catatan</th></tr></thead>
                                <tbody>
                                    @foreach ($growthRecords->reverse() as $r)
                                        <tr><td>{{ tanggal($r->measured_at, 'd M Y') }}</td><td>{{ $r->weight ? $r->weight.' kg' : '-' }}</td><td>{{ $r->height ? $r->height.' cm' : '-' }}</td><td>{{ $r->head_circumference ? $r->head_circumference.' cm' : '-' }}</td><td>{{ $r->note }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-card>
                <div class="space-y-6">
                    <x-card title="Profil kesehatan">
                        <dl class="space-y-4">
                            <x-info label="Golongan darah">{{ $student->blood_type }}</x-info>
                            <x-info label="Alergi">{{ $student->allergies }}</x-info>
                            <x-info label="Riwayat penyakit">{{ $student->medical_history }}</x-info>
                            <x-info label="Imunisasi">{{ $student->immunizations }}</x-info>
                            <x-info label="Kebutuhan khusus">{{ $student->special_needs }}</x-info>
                            <x-info label="Catatan makanan & gizi">{{ $student->dietary_notes }}</x-info>
                        </dl>
                    </x-card>
                    <x-card title="Insiden & catatan sakit" :padding="false">
                        <x-slot:actions>@if ($canManageHealth)<x-button size="sm" variant="secondary" icon="plus" wire:click="openIncident">Catat</x-button>@endif</x-slot:actions>
                        <ul class="divide-y divide-slate-100">
                            @forelse ($incidents as $i)
                                <li class="px-5 py-4 text-sm">
                                    <div class="flex items-center justify-between gap-2"><x-badge :color="$i->type === 'sakit' ? 'amber' : 'rose'">{{ \App\Models\HealthIncident::TYPES[$i->type] }}</x-badge><span class="text-xs text-slate-500">{{ tanggal($i->occurred_at, 'd M Y H.i') }}</span></div>
                                    <p class="mt-2">{{ $i->description }}</p>
                                    @if ($i->action_taken)<p class="mt-1 text-slate-500">Penanganan: {{ $i->action_taken }}</p>@endif
                                </li>
                            @empty
                                <li class="px-5 py-6 text-sm text-slate-500">Tidak ada catatan.</li>
                            @endforelse
                        </ul>
                    </x-card>
                </div>
            </div>
        @elseif ($tab === 'kehadiran')
            <div class="mb-6 grid gap-4 sm:grid-cols-4">
                @foreach (\App\Models\Attendance::STATUSES as $code => [$label, $color])
                    <div class="card p-5"><p class="text-sm text-slate-500">{{ $label }}</p><p class="font-display text-3xl font-semibold">{{ $attendanceSummary[$code] ?? 0 }}</p></div>
                @endforeach
            </div>
            <x-card title="30 catatan terakhir" :padding="false">
                <table class="table">
                    <thead><tr><th>Tanggal</th><th>Status</th><th>Datang</th><th>Pulang</th><th>Catatan</th></tr></thead>
                    <tbody>
                        @forelse ($attendances as $a)
                            <tr><td>{{ tanggal($a->date, 'l, d M Y') }}</td><td><x-badge :color="\App\Models\Attendance::STATUSES[$a->status][1]">{{ $a->status_label }}</x-badge></td><td>{{ $a->check_in ? substr($a->check_in, 0, 5) : '-' }}</td><td>{{ $a->check_out ? substr($a->check_out, 0, 5) : '-' }}</td><td>{{ $a->note }}</td></tr>
                        @empty
                            <tr><td colspan="5"><x-empty icon="calendar-check" title="Belum ada presensi" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-card>
        @elseif ($tab === 'perkembangan')
            <div class="grid gap-6 lg:grid-cols-2">
                @foreach ($aspects as $aspect)
                    <x-card :title="$aspect->name" :subtitle="($observations[$aspect->id] ?? collect())->count().' observasi'">
                        <ul class="space-y-3">
                            @forelse (($observations[$aspect->id] ?? collect())->take(4) as $o)
                                <li class="rounded-xl bg-slate-50 p-3 text-sm">
                                    <div class="flex items-center justify-between gap-2"><x-badge :color="$o->level_color">{{ $o->level }}</x-badge><span class="text-xs text-slate-500">{{ tanggal($o->observed_at, 'd M Y') }}</span></div>
                                    <p class="mt-2">{{ $o->note }}</p>
                                    @if ($o->indicator)<p class="mt-1 text-xs text-slate-500">{{ $o->indicator->description }}</p>@endif
                                </li>
                            @empty
                                <li class="text-sm text-slate-500">Belum ada observasi.</li>
                            @endforelse
                        </ul>
                    </x-card>
                @endforeach
            </div>
            <x-card title="Laporan semester" class="mt-6" :padding="false">
                <ul class="divide-y divide-slate-100">
                    @forelse ($reports as $report)
                        <li class="flex items-center justify-between gap-3 px-5 py-4">
                            <span class="font-semibold">{{ $report->academicYear->label }}</span>
                            <span class="flex items-center gap-2"><x-badge :color="$report->status_color">{{ $report->status_label }}</x-badge>
                                @if (auth()->user()->can('laporan_perkembangan.lihat'))<a href="{{ route('reports.edit', $report) }}" wire:navigate class="btn btn-secondary btn-sm">Buka</a>@endif</span>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-sm text-slate-500">Belum ada laporan semester.</li>
                    @endforelse
                </ul>
            </x-card>
        @elseif ($tab === 'keuangan')
            <x-card title="Riwayat tagihan" :padding="false">
                <table class="table">
                    <thead><tr><th>Tagihan</th><th>Jatuh tempo</th><th class="text-right">Total</th><th class="text-right">Sisa</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($invoices as $inv)
                            <tr><td><p class="font-semibold">{{ $inv->title }}</p><p class="text-xs text-slate-500">{{ $inv->number }}</p></td><td>{{ tanggal($inv->due_date, 'd M Y') }}</td><td class="text-right">{{ rupiah($inv->total) }}</td><td class="text-right">{{ rupiah($inv->remaining) }}</td><td><x-badge :color="$inv->status_color">{{ $inv->status_label }}</x-badge></td></tr>
                        @empty
                            <tr><td colspan="5"><x-empty icon="receipt" title="Belum ada tagihan" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-card>
        @elseif ($tab === 'riwayat')
            <x-card title="Riwayat kelompok belajar">
                <ol class="relative space-y-6 border-l-2 border-brand-100 pl-6">
                    @forelse ($histories as $h)
                        <li>
                            <span class="absolute -left-[7px] mt-1.5 size-3 rounded-full bg-brand-500"></span>
                            <p class="font-semibold">{{ $h->classGroup->name }}</p>
                            <p class="text-sm text-slate-500">{{ tanggal($h->started_at) }} – {{ $h->ended_at ? tanggal($h->ended_at) : 'sekarang' }} · {{ $h->academicYear?->label }}</p>
                            @if ($h->note)<p class="text-sm text-slate-500">{{ $h->note }}</p>@endif
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">Belum ada riwayat.</li>
                    @endforelse
                </ol>
            </x-card>
        @endif
    </div>

    {{-- Modal --}}
    <x-modal wire:model="showGrowth" title="Catat pertumbuhan">
        <form wire:submit="saveGrowth" id="growth-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Tanggal ukur" type="date" wire:model="growth.measured_at" class="sm:col-span-2" />
            <x-input label="Berat badan (kg)" type="number" step="0.1" wire:model="growth.weight" />
            <x-input label="Tinggi badan (cm)" type="number" step="0.1" wire:model="growth.height" />
            <x-input label="Lingkar kepala (cm)" type="number" step="0.1" wire:model="growth.head_circumference" />
            <x-input label="Catatan" wire:model="growth.note" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="growth-form" wire:target="saveGrowth">Simpan</x-button></x-slot:footer>
    </x-modal>

    <x-modal wire:model="showIncident" title="Catatan kesehatan / insiden">
        <form wire:submit="saveIncident" id="incident-form" class="grid gap-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input label="Waktu kejadian" type="datetime-local" wire:model="incident.occurred_at" />
                <x-select label="Jenis" wire:model="incident.type" :options="\App\Models\HealthIncident::TYPES" />
            </div>
            <x-textarea label="Kronologi / kondisi" wire:model="incident.description" rows="3" />
            <x-textarea label="Penanganan / pertolongan pertama" wire:model="incident.action_taken" rows="2" />
            <x-checkbox wire:model="incident.guardian_notified" label="Kirim pemberitahuan ke wali" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="incident-form" wire:target="saveIncident">Simpan</x-button></x-slot:footer>
    </x-modal>

    <x-modal wire:model="showStatus" title="Ubah status peserta didik">
        <form wire:submit="saveStatus" id="status-form" class="grid gap-4">
            <x-select label="Status baru" wire:model.live="newStatus" :options="\App\Models\Student::STATUSES" />
            <x-textarea label="Keterangan" wire:model="statusReason" rows="2" placeholder="Contoh: pindah ke TK Pertiwi Kedungwuni" />
            @if (in_array($newStatus, ['mutasi', 'lulus', 'nonaktif']))
                <x-alert type="warning">Anak tidak lagi tampil di presensi dan tagihan bulanan. Akses wali ke data riwayat tetap tersedia sebagai arsip.</x-alert>
            @endif
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="status-form" wire:target="saveStatus">Simpan status</x-button></x-slot:footer>
    </x-modal>
</div>
