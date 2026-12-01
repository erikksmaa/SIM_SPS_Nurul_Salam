<div>
    {{-- Child greeting banner --}}
    <div class="relative mb-6 overflow-hidden rounded-[2rem] bg-gradient-to-br from-brand-600 via-brand-700 to-brand-800 p-6 text-white shadow-[0_10px_28px_rgba(42,30,24,0.12)] sm:p-8">
        <div class="pointer-events-none absolute inset-0 bg-kawung-light opacity-20"></div>
        {{-- Ornamen cincin konsentris tipis di ruang kosong tengah-kanan --}}
        <svg class="pointer-events-none absolute top-1/2 right-[22%] hidden size-72 -translate-y-1/2 text-white/15 md:block" viewBox="0 0 200 200" fill="none" stroke="currentColor" aria-hidden="true">
            <circle cx="100" cy="100" r="30" stroke-width="1.5"/>
            <circle cx="100" cy="100" r="52" stroke-width="1.25"/>
            <circle cx="100" cy="100" r="74" stroke-width="1" stroke-dasharray="4 6"/>
            <circle cx="100" cy="100" r="96" stroke-width="1"/>
            <circle cx="152" cy="100" r="4" fill="#f5b52e" stroke="none"/>
            <circle cx="47" cy="148" r="3" fill="#e2577f" stroke="none"/>
        </svg>
        <div class="relative flex flex-wrap items-center gap-5">
            <x-avatar :name="$child->name" :src="$child->photo_thumb_url" size="size-20 text-2xl" class="ring-4 ring-white/25" />
            <div class="min-w-0 flex-1">
                <p class="text-brand-100">Assalamu'alaikum, {{ auth()->user()->name }}</p>
                <h1 class="font-display text-3xl font-semibold">{{ $child->nickname ?: $child->name }} hari ini</h1>
                <p class="mt-1 text-sm text-brand-100">{{ $child->classGroup?->name }} · {{ $child->age }} · {{ tanggal(today(), 'l, d F Y') }}</p>
            </div>
            <div class="rounded-2xl bg-white/10 px-5 py-3 text-center ring-1 ring-white/20 backdrop-blur-sm">
                <p class="text-xs text-brand-100">Kehadiran hari ini</p>
                <p class="font-display text-xl font-semibold">{{ $today ? $today->status_label : 'Belum dicatat' }}</p>
                @if ($today?->check_in)<p class="text-xs text-brand-100">Datang {{ substr($today->check_in, 0, 5) }}</p>@endif
            </div>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-[1.5fr_1fr] xl:gap-8">
        <div class="space-y-6">
            {{-- Buku penghubung terakhir --}}
            <x-card title="Buku penghubung" :subtitle="$note ? tanggal($note->date, 'l, d M Y').' · '.$note->teacher?->name : null">
                <x-slot:actions><a href="{{ route('parent.activities') }}" wire:navigate class="text-sm font-semibold text-brand-700">Semua catatan</a></x-slot:actions>
                @if ($note)
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ([
                            ['Suasana hati', \App\Models\DailyNote::MOODS[$note->mood] ?? '-', \App\Models\DailyNote::MOOD_ICONS[$note->mood] ?? 'smile', 'bg-mentari-soft', 'bg-white text-amber-600', 'text-amber-800'],
                            ['Makan', \App\Models\DailyNote::MEALS[$note->meal] ?? '-', 'utensils', 'bg-brand-50', 'bg-white text-brand-600', 'text-brand-700'],
                            ['Minum', $note->drink ?? '-', 'droplets', 'bg-langit-soft', 'bg-white text-langit', 'text-sky-800'],
                            ['Istirahat', \App\Models\DailyNote::RESTS[$note->rest] ?? '-', 'moon-star', 'bg-jambu-soft', 'bg-white text-jambu', 'text-rose-800'],
                        ] as [$tileLabel, $tileValue, $tileIcon, $tileBg, $tileIconTone, $tileLabelTone])
                            <div class="rounded-2xl {{ $tileBg }} p-3 text-center">
                                <span class="mx-auto flex size-9 items-center justify-center rounded-xl {{ $tileIconTone }} shadow-xs"><x-icon :name="$tileIcon" class="size-5" /></span>
                                <p class="mt-2 text-xs {{ $tileLabelTone }}">{{ $tileLabel }}</p>
                                <p class="mt-0.5 font-semibold">{{ $tileValue }}</p>
                            </div>
                        @endforeach
                    </div>
                    @if ($note->teacher_note)<p class="mt-4 rounded-2xl bg-slate-50 p-4 leading-relaxed">{{ $note->teacher_note }}</p>@endif
                    @if ($note->supplies)<x-alert type="warning" icon="backpack" class="mt-3">Mohon dibawakan: {{ $note->supplies }}</x-alert>@endif
                @else
                    <p class="text-sm text-slate-500">Belum ada catatan dari guru.</p>
                @endif
            </x-card>

            <x-card title="Kegiatan terbaru di kelas">
                <div class="grid gap-4 sm:grid-cols-3">
                    @forelse ($activities as $a)
                        <div>
                            <div class="aspect-[4/3] overflow-hidden rounded-2xl bg-kabut">
                                @if ($a->photo_url)<img src="{{ $a->photo_thumb_url }}" alt="" class="size-full object-cover" loading="lazy">@else<div class="flex size-full items-center justify-center"><x-icon name="palette" class="size-8 text-brand-300" /></div>@endif
                            </div>
                            <p class="mt-2 text-xs text-slate-500">{{ tanggal($a->date, 'd M') }} · {{ $a->category_label }}</p>
                            <p class="font-semibold leading-snug">{{ $a->title }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500 sm:col-span-3">Belum ada kegiatan.</p>
                    @endforelse
                </div>
            </x-card>
        </div>

        <div class="space-y-6">
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2">
                <x-stat label="Hadir bulan ini" :value="($attendance['H'] ?? 0).' hari'" icon="calendar-check" :href="route('parent.attendance')" />
                <x-stat label="Tagihan aktif" :value="$outstanding->count()" :hint="$outstanding->count() ? rupiah($outstanding->sum('remaining')) : 'Semua lunas'" icon="wallet" color="mentari" :href="route('parent.bills')" />
            </div>

            @if ($latestObservation)
                <x-card title="Catatan perkembangan terakhir">
                    <x-badge :color="$latestObservation->level_color">{{ $latestObservation->aspect->name }} · {{ $latestObservation->level_label }}</x-badge>
                    <p class="mt-3 text-sm leading-relaxed">{{ $latestObservation->note }}</p>
                    <a href="{{ route('parent.development') }}" wire:navigate class="mt-3 inline-block text-sm font-semibold text-brand-700">Lihat perkembangan</a>
                </x-card>
            @endif

            @if ($schedule->isNotEmpty())
                <x-card title="Jadwal hari ini" :subtitle="tanggal(today(), 'l, d M')" :padding="false">
                    <ul class="divide-y divide-slate-100">
                        @foreach ($schedule as $s)
                            <li class="flex gap-3 px-5 py-2.5 text-sm"><span class="w-24 shrink-0 font-mono text-xs text-slate-500">{{ $s->time_range }}</span><span>{{ $s->title }}<span class="block text-xs text-slate-400">{{ $s->room }}</span></span></li>
                        @endforeach
                    </ul>
                </x-card>
            @endif

            <x-card title="Pengumuman" :padding="false">
                <ul class="divide-y divide-slate-100">
                    @forelse ($announcements as $a)
                        <li class="px-5 py-3"><a href="{{ route('announcements') }}" wire:navigate class="block"><span class="block font-semibold">{{ $a->title }}</span><span class="text-xs text-slate-500">{{ $a->published_at->diffForHumans() }}</span></a></li>
                    @empty
                        <li class="px-5 py-6 text-sm text-slate-500">Belum ada pengumuman.</li>
                    @endforelse
                </ul>
            </x-card>

            <x-card title="Agenda sekolah" :padding="false">
                <ul class="divide-y divide-slate-100">
                    @forelse ($events as $e)
                        <li class="flex gap-3 px-5 py-3">
                            <span class="w-11 shrink-0 text-center"><span class="block font-display text-lg leading-none font-semibold text-brand-700">{{ $e->start_at->format('d') }}</span><span class="text-[11px] text-slate-500">{{ $e->start_at->translatedFormat('M') }}</span></span>
                            <span><span class="block text-sm font-semibold">{{ $e->title }}</span><span class="text-xs text-slate-500">{{ $e->type_label }}</span></span>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-sm text-slate-500">Belum ada agenda.</li>
                    @endforelse
                </ul>
            </x-card>
        </div>
    </div>
</div>
