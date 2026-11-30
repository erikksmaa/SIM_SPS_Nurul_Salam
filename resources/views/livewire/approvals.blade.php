<div>
    <x-page-header title="Pusat persetujuan" :subtitle="($ppdb->count() + $reports->count() + $leaves->count() + $letters->count() + $plans->count() + $budgets->count()).' item menunggu keputusan Anda'" />

    <div class="grid gap-6 xl:grid-cols-3">
        <x-card title="Keputusan PPDB" :subtitle="$ppdb->count().' pendaftar terverifikasi'" :padding="false">
            <ul class="divide-y divide-slate-100">
                @forelse ($ppdb as $r)
                    <li class="flex items-center justify-between gap-3 px-5 py-3">
                        <span class="min-w-0"><span class="block truncate font-semibold">{{ $r->child_name }}</span><span class="text-xs text-slate-500">{{ umur($r->birth_date) }} · {{ $r->status_label }}</span></span>
                        <a href="{{ route('ppdb.registrations.show', $r) }}" wire:navigate class="btn btn-secondary btn-sm">Putuskan</a>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada antrean.</li>
                @endforelse
            </ul>
        </x-card>

        <x-card title="Laporan perkembangan" :subtitle="$reports->count().' menunggu pengesahan'" :padding="false">
            <ul class="divide-y divide-slate-100">
                @forelse ($reports as $r)
                    <li class="flex items-center justify-between gap-3 px-5 py-3">
                        <span class="min-w-0"><span class="block truncate font-semibold">{{ $r->student->name }}</span><span class="text-xs text-slate-500">{{ $r->classGroup?->name }} · {{ $r->teacher?->name }}</span></span>
                        <a href="{{ route('reports.edit', $r) }}" wire:navigate class="btn btn-secondary btn-sm">Tinjau</a>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada antrean.</li>
                @endforelse
            </ul>
        </x-card>

        <x-card title="Izin & cuti pegawai" :subtitle="$leaves->count().' pengajuan'" :padding="false">
            <ul class="divide-y divide-slate-100">
                @forelse ($leaves as $l)
                    <li class="flex items-center justify-between gap-3 px-5 py-3">
                        <span class="min-w-0"><span class="block truncate font-semibold">{{ $l->user->name }}</span><span class="text-xs text-slate-500">{{ \App\Models\StaffLeave::TYPES[$l->type] }} · {{ $l->days }} hari · {{ tanggal($l->start_date, 'd M') }}</span></span>
                        <a href="{{ route('staff.leaves') }}" wire:navigate class="btn btn-secondary btn-sm">Tinjau</a>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada antrean.</li>
                @endforelse
            </ul>
        </x-card>
        <x-card title="Surat keluar" :subtitle="$letters->count().' menunggu pengesahan'" :padding="false">
            <ul class="divide-y divide-slate-100">
                @forelse ($letters as $l)
                    <li class="flex items-center justify-between gap-3 px-5 py-3">
                        <span class="min-w-0"><span class="block truncate font-semibold">{{ $l->subject }}</span><span class="text-xs text-slate-500">{{ $l->type_label }} · {{ $l->creator?->name }}</span></span>
                        <a href="{{ route('letters.index', ['tab' => 'keluar']) }}" wire:navigate class="btn btn-secondary btn-sm">Tinjau</a>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada antrean.</li>
                @endforelse
            </ul>
        </x-card>

        <x-card title="RPPM / RPPH" :subtitle="$plans->count().' menunggu tinjauan'" :padding="false">
            <ul class="divide-y divide-slate-100">
                @forelse ($plans as $p)
                    <li class="flex items-center justify-between gap-3 px-5 py-3">
                        <span class="min-w-0"><span class="block truncate font-semibold">{{ strtoupper($p->type) }} · {{ $p->theme }}</span><span class="text-xs text-slate-500">{{ $p->classGroup?->name }} · {{ $p->creator?->name }}</span></span>
                        <a href="{{ route('learning.plans', ['status' => 'submitted']) }}" wire:navigate class="btn btn-secondary btn-sm">Tinjau</a>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada antrean.</li>
                @endforelse
            </ul>
        </x-card>

        <x-card title="Anggaran (RAPBS)" :subtitle="$budgets->count().' menunggu pengesahan'" :padding="false">
            <ul class="divide-y divide-slate-100">
                @forelse ($budgets as $b)
                    <li class="flex items-center justify-between gap-3 px-5 py-3">
                        <span class="min-w-0"><span class="block truncate font-semibold">{{ $b->name }}</span><span class="text-xs text-slate-500">{{ tanggal($b->period_start, 'M Y') }} – {{ tanggal($b->period_end, 'M Y') }}</span></span>
                        <a href="{{ route('finance.budgets', ['anggaran' => $b->id]) }}" wire:navigate class="btn btn-secondary btn-sm">Tinjau</a>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada antrean.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
</div>
