<x-layouts.public title="Agenda Sekolah">
    @include('public.partials.page-hero', ['heading' => 'Agenda & kalender', 'lead' => 'Kegiatan, hari libur, dan pertemuan wali yang akan datang.'])

    <section class="py-16">
        <div class="mx-auto max-w-4xl px-4 sm:px-6">
            @forelse ($events as $month => $items)
                <h2 class="mb-4 font-display text-2xl font-semibold text-brand-900 @if (! $loop->first) mt-12 @endif">{{ $month }}</h2>
                <ul class="divide-y divide-slate-100 rounded-[1.75rem] ring-1 ring-slate-100">
                    @foreach ($items as $event)
                        <li class="flex gap-5 p-5">
                            <span class="w-14 shrink-0 text-center">
                                <span class="block font-display text-3xl leading-none font-semibold text-brand-800">{{ $event->start_at->format('d') }}</span>
                                <span class="text-xs text-slate-500">{{ $event->start_at->translatedFormat('l') }}</span>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-tinta">{{ $event->title }}</span>
                                    <x-badge :color="$event->type_color">{{ $event->type_label }}</x-badge>
                                </span>
                                @if ($event->description)<span class="mt-1 block text-sm text-slate-600">{{ $event->description }}</span>@endif
                                <span class="mt-1 block text-sm text-slate-500">
                                    {{ $event->is_holiday ? 'Sepanjang hari' : $event->start_at->format('H.i').' WIB' }}{{ $event->location ? ' · '.$event->location : '' }}
                                </span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @empty
                <x-empty icon="calendar-days" title="Belum ada agenda" text="Agenda sekolah yang akan datang akan tampil di sini." />
            @endforelse
        </div>
    </section>
</x-layouts.public>
