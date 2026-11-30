<x-layouts.app title="Laporan & Ekspor">
    <x-page-header title="Laporan & ekspor" subtitle="Unduh data dalam format CSV — bisa langsung dibuka di Excel atau Google Sheets. Untuk PDF, gunakan tombol cetak pada laporan perkembangan dan kuitansi." />

    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($reports as $type => [$title, $desc])
            <div class="card flex flex-col p-5">
                <span class="flex size-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-icon name="file-spreadsheet" class="size-5" /></span>
                <p class="mt-4 font-display text-lg font-semibold">{{ $title }}</p>
                <p class="text-sm text-slate-500">{{ $desc }}</p>
                @if (in_array($type, ['attendance', 'cash', 'staff-attendance']))
                    <form method="GET" action="{{ route('exports.download', $type) }}" class="mt-4 flex flex-wrap gap-2">
                        @if ($type === 'attendance')
                            <select name="kelompok" class="form-control w-auto flex-1 py-2">@foreach ($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select>
                        @endif
                        <input type="month" name="bulan" value="{{ now()->format('Y-m') }}" class="form-control w-auto flex-1 py-2">
                        <button class="btn btn-primary btn-sm"><x-icon name="download" class="size-4" /> Unduh</button>
                    </form>
                @else
                    <a href="{{ route('exports.download', $type) }}" class="btn btn-secondary btn-sm mt-4 self-start"><x-icon name="download" class="size-4" /> Unduh CSV</a>
                @endif
            </div>
        @endforeach
    </div>
</x-layouts.app>
