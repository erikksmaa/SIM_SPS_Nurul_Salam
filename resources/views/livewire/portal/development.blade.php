<div>
    <x-page-header :title="'Perkembangan '.($child->nickname ?: $child->name)" subtitle="Setiap anak berkembang dengan ritmenya sendiri. Capaian dibandingkan dengan perkembangan Ananda sebelumnya, bukan dengan teman." />

    @if ($reports->isNotEmpty())
        <x-card title="Laporan semester" class="mb-6" :padding="false">
            <ul class="divide-y divide-slate-100">
                @foreach ($reports as $r)
                    <li class="flex items-center justify-between gap-3 px-5 py-4">
                        <span class="flex items-center gap-3"><span class="flex size-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="file-text" class="size-5" /></span><span><span class="block font-semibold">{{ $r->academicYear->label }}</span><span class="text-xs text-slate-500">Terbit {{ tanggal($r->published_at) }}</span></span></span>
                        <a href="{{ route('reports.print', $r) }}" target="_blank" class="btn btn-primary btn-sm"><x-icon name="download" class="size-4" /> Lihat & unduh</a>
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endif

    <div class="mb-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($aspects as $aspect)
            @php $o = $latest[$aspect->id] ?? null; @endphp
            <div class="card p-5">
                <p class="font-display font-semibold">{{ $aspect->name }}</p>
                @if ($o)
                    <x-badge :color="$o->level_color" class="mt-2">{{ $o->level_label }}</x-badge>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $o->note }}</p>
                    <p class="mt-2 text-xs text-slate-400">{{ tanggal($o->observed_at, 'd M Y') }}</p>
                @else
                    <p class="mt-2 text-sm text-slate-400">Belum ada catatan.</p>
                @endif
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <x-card title="Grafik pertumbuhan">
            @if ($growth->isNotEmpty())
                <div class="h-64" x-data="chart(@js($chart))"><canvas x-ref="canvas"></canvas></div>
            @else
                <x-empty icon="ruler" title="Belum ada pengukuran" />
            @endif
        </x-card>
        <x-card title="Portofolio karya">
            @if ($portfolio->isNotEmpty())
                <div class="grid grid-cols-3 gap-2">
                    @foreach ($portfolio as $p)
                        <a href="{{ $p->photo_url }}" target="_blank" class="group relative aspect-square overflow-hidden rounded-xl">
                            <img src="{{ $p->photo_thumb_url }}" alt="{{ $p->note }}" class="size-full object-cover transition group-hover:scale-105" loading="lazy">
                            <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-tinta/70 p-2 text-[11px] text-white">{{ $p->aspect->code }} · {{ tanggal($p->observed_at, 'd M') }}</span>
                        </a>
                    @endforeach
                </div>
            @else
                <x-empty icon="folder-heart" title="Portofolio masih kosong" text="Foto hasil karya Ananda akan muncul di sini saat guru menambahkannya." />
            @endif
        </x-card>
    </div>
</div>
