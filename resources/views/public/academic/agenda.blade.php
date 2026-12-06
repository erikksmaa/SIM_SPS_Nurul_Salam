{{-- Akademik › Agenda & kalender: kalender bulanan (Sen–Min), keterangan kategori, agenda akan datang, daftar bulan ini. --}}
@php
    $days = collect(\Carbon\CarbonPeriod::create($gridStart, $gridEnd));
    $prev = $month->copy()->subMonth()->format('Y-m');
    $next = $month->copy()->addMonth()->format('Y-m');
    $color = fn ($event) => $event->category?->color ?? '#94a3b8';
    $detail = fn ($event) => [
        'title' => $event->title,
        'category' => $event->category?->name,
        'color' => $color($event),
        'date' => tanggal($event->start_at, 'l, d F Y'),
        'time' => $event->start_at->format('H:i') !== '00:00' ? $event->start_at->format('H.i').($event->end_at ? ' – '.$event->end_at->format('H.i') : '') : null,
        'location' => $event->location,
        'description' => $event->description,
    ];
@endphp
<x-layouts.public title="Agenda & kalender" description="Jadwal libur, kegiatan sekolah, parenting, outing class, dan wisuda.">
    @if ($upcoming->isNotEmpty())
        @push('head')
            <script type="application/ld+json">{!! json_encode($upcoming->reject(fn ($event) => $event->is_holiday)->map(fn ($event) => array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Event',
                'name' => $event->title,
                'description' => $event->description,
                'startDate' => $event->start_at->toIso8601String(),
                'endDate' => $event->end_at?->toIso8601String(),
                'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
                'location' => ['@type' => 'Place', 'name' => $event->location ?: setting('school_name'), 'address' => setting('address')],
                'organizer' => ['@type' => 'Organization', 'name' => setting('school_full_name', setting('school_name')), 'url' => route('home')],
            ]))->values(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        @endpush
    @endif
    <x-site.page-hero title="Agenda & kalender pendidikan" lead="Jadwal libur, kegiatan sekolah, parenting, outing class, dan wisuda." :breadcrumbs="['Akademik' => null]" />

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-14" x-data="{ event: null }" x-on:keydown.escape.window="event = null">
        <div class="grid gap-8 lg:grid-cols-[1fr_20rem]">
            <section>
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-display text-[1.75rem] font-bold text-tinta">{{ $month->translatedFormat('F Y') }}</h2>
                    <nav class="flex items-center gap-2" aria-label="Pindah bulan">
                        <a href="{{ route('agenda', ['bulan' => $prev]) }}" class="flex size-10 items-center justify-center rounded-full border border-krem-tua bg-white hover:bg-krem" aria-label="Bulan sebelumnya"><x-icon name="chevron-left" class="size-4" /></a>
                        <a href="{{ route('agenda') }}" class="rounded-full border border-krem-tua bg-white px-4 py-2 text-sm font-semibold hover:bg-krem">Bulan ini</a>
                        <a href="{{ route('agenda', ['bulan' => $next]) }}" class="flex size-10 items-center justify-center rounded-full border border-krem-tua bg-white hover:bg-krem" aria-label="Bulan berikutnya"><x-icon name="chevron-right" class="size-4" /></a>
                    </nav>
                </div>

                <div class="overflow-hidden rounded-3xl border border-krem-tua bg-white">
                    <div class="grid grid-cols-7 bg-krem text-center text-xs font-semibold text-slate-600 sm:text-sm">
                        @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $label)
                            <div @class(['py-2.5', 'text-jambu' => $label === 'Min'])>{{ $label }}</div>
                        @endforeach
                    </div>
                    <div class="grid grid-cols-7">
                        @foreach ($days as $day)
                            @php $events = $byDay[$day->toDateString()] ?? collect(); $inMonth = $day->isSameMonth($month); @endphp
                            <div @class(['min-h-16 border-t border-l border-krem-tua p-1.5 sm:min-h-28 sm:p-2', 'border-l-0' => $day->isMonday(), 'bg-slate-50/60' => ! $inMonth])>
                                <span @class([
                                    'inline-flex size-7 items-center justify-center rounded-full text-sm',
                                    'bg-jambu font-bold text-white' => $day->isToday(),
                                    'text-jambu' => ! $day->isToday() && $day->isSunday(),
                                    'text-slate-400' => ! $day->isToday() && ! $day->isSunday() && ! $inMonth,
                                    'text-tinta' => ! $day->isToday() && ! $day->isSunday() && $inMonth,
                                ])>{{ $day->day }}</span>
                                <div class="mt-1 space-y-1">
                                    @foreach ($events as $event)
                                        <button type="button" x-on:click="event = @js($detail($event))"
                                                class="flex w-full items-center gap-1 rounded-md px-1 py-0.5 text-left text-[11px] font-semibold text-tinta sm:px-1.5"
                                                style="background-color: {{ $color($event) }}22" title="{{ $event->title }}">
                                            <span class="size-2 shrink-0 rounded-full" style="background-color: {{ $color($event) }}"></span>
                                            <span class="hidden truncate sm:inline">{{ $event->title }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <h2 class="mt-12 font-display text-xl font-bold text-tinta">Daftar agenda bulan ini</h2>
                @if ($thisMonth->isEmpty())
                    <x-site.empty class="mt-4" icon="calendar-days" title="Belum ada agenda bulan ini" />
                @else
                    <ul class="mt-4 space-y-3">
                        @foreach ($thisMonth as $event)
                            @php $info = $detail($event); @endphp
                            <li>
                                <button type="button" x-on:click="event = @js($info)" class="flex w-full gap-4 rounded-3xl border border-krem-tua bg-white p-5 text-left transition hover:border-brand-200">
                                    <span class="mt-1.5 size-3 shrink-0 rounded-full" style="background-color: {{ $info['color'] }}"></span>
                                    <span class="min-w-0">
                                        <span class="block font-semibold text-tinta">{{ $event->title }}</span>
                                        <span class="block text-sm text-slate-500">{{ collect([tanggal($event->start_at, 'd F Y'), $info['time'], $event->location])->filter()->implode(' · ') }}</span>
                                        @if ($event->description)<span class="mt-1 block text-slate-600">{{ $event->description }}</span>@endif
                                    </span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <aside class="space-y-6">
                <div class="rounded-3xl border border-krem-tua bg-white p-6">
                    <h2 class="font-display text-lg font-bold text-tinta">Keterangan</h2>
                    <ul class="mt-4 space-y-2.5">
                        @foreach ($categories as $category)
                            <li class="flex items-center gap-3 text-slate-700"><span class="size-3 rounded-full" style="background-color: {{ $category->color }}"></span> {{ $category->name }}</li>
                        @endforeach
                    </ul>
                </div>
                <div class="rounded-3xl border border-krem-tua bg-white p-6">
                    <h2 class="font-display text-lg font-bold text-tinta">Akan datang</h2>
                    @if ($upcoming->isEmpty())
                        <p class="mt-3 text-sm text-slate-500">Belum ada agenda mendatang.</p>
                    @else
                        <ul class="mt-4 space-y-3">
                            @foreach ($upcoming as $event)
                                <li>
                                    <button type="button" x-on:click="event = @js($detail($event))" class="flex w-full items-center gap-3 text-left">
                                        <x-site.date-block :date="$event->start_at" size="sm" />
                                        <span class="text-sm font-semibold text-tinta">{{ $event->title }}</span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </aside>
        </div>

        {{-- Detail agenda --}}
        <template x-teleport="body">
            <div x-show="event" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center bg-tinta/60 p-4" x-on:click.self="event = null" role="dialog" aria-modal="true" x-bind:aria-label="event?.title">
                <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl" x-trap.noscroll="event">
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex items-center gap-2 rounded-full bg-krem px-3 py-1 text-xs font-semibold text-slate-700" x-show="event?.category">
                            <span class="size-2.5 rounded-full" x-bind:style="'background-color:' + event?.color"></span><span x-text="event?.category"></span>
                        </span>
                        <button type="button" class="btn-icon -mt-1 -mr-1" x-on:click="event = null" aria-label="Tutup"><x-icon name="x" /></button>
                    </div>
                    <h3 class="mt-3 font-display text-2xl font-bold text-tinta" x-text="event?.title"></h3>
                    <ul class="mt-4 space-y-2 text-slate-600">
                        <li class="flex items-center gap-2"><x-icon name="calendar" class="size-4" /><span x-text="event?.date"></span></li>
                        <li class="flex items-center gap-2" x-show="event?.time"><x-icon name="clock" class="size-4" /><span x-text="event?.time"></span></li>
                        <li class="flex items-center gap-2" x-show="event?.location"><x-icon name="map-pin" class="size-4" /><span x-text="event?.location"></span></li>
                    </ul>
                    <p class="mt-4 text-slate-700" x-show="event?.description" x-text="event?.description"></p>
                </div>
            </div>
        </template>
    </div>
</x-layouts.public>
