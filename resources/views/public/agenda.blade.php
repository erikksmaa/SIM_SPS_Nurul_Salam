<x-layouts.public title="Agenda Sekolah">
    <x-site.page-hero title="Agenda & kalender" lead="Kegiatan, hari libur, dan pertemuan wali yang akan datang." />

    <section class="py-16">
        <div class="mx-auto max-w-4xl px-4 sm:px-6">
            @forelse ($events as $month => $items)
                <h2 class="mb-4 font-display text-2xl font-semibold text-brand-900 @if (! $loop->first) mt-12 @endif">{{ $month }}</h2>
                <ul class="space-y-3">
                    @foreach ($items as $event)
                        <x-site.card as="li" class="flex gap-5 bg-krem/50 p-4 sm:p-5" :hover="false">
                            <x-site.date-block :date="$event->start_at" />
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-tinta">{{ $event->title }}</span>
                                    <x-badge :color="$event->type_color">{{ $event->type_label }}</x-badge>
                                </span>
                                @if ($event->description)<span class="mt-1 block text-sm text-slate-600">{{ $event->description }}</span>@endif
                                <span class="mt-1 block text-sm text-slate-500">
                                    {{ $event->start_at->translatedFormat('l') }} · {{ $event->is_holiday ? 'Sepanjang hari' : $event->start_at->format('H.i').' WIB' }}{{ $event->location ? ' · '.$event->location : '' }}
                                </span>
                            </span>
                        </x-site.card>
                    @endforeach
                </ul>
            @empty
                <x-site.empty icon="calendar-days" title="Belum ada agenda" text="Agenda sekolah yang akan datang akan tampil di sini." />
            @endforelse
        </div>
    </section>
</x-layouts.public>
