@if ($partners->isEmpty())
    <x-site.empty icon="heart-handshake" title="Belum ada mitra yang ditampilkan" text="Lembaga yang bekerja sama dengan sekolah akan tampil di sini." />
@else
    <div class="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-3">
        @foreach ($partners as $partner)
            <x-site.card class="flex flex-col p-4 sm:p-6">
                <div class="flex items-center gap-4">
                    @if ($partner->logo)
                        <img src="{{ $partner->logo_thumb_url }}" alt="Logo {{ $partner->name }}" class="size-16 shrink-0 rounded-2xl bg-white object-contain p-1.5 ring-1 ring-krem-tua" loading="lazy">
                    @else
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-krem font-display text-base sm:size-16 sm:rounded-2xl sm:text-xl font-bold text-brand-700 ring-1 ring-krem-tua" aria-hidden="true">{{ initials($partner->name) }}</span>
                    @endif
                    <div class="min-w-0">
                        <h3 class="font-display text-[0.9375rem] leading-snug font-bold text-tinta sm:text-xl">{{ $partner->name }}</h3>
                        @if ($partner->kind)<x-site.badge color="hijau" class="mt-1">{{ $partner->kind }}</x-site.badge>@endif
                    </div>
                </div>
                @if ($partner->description)<p class="mt-4 flex-1 text-slate-600">{{ $partner->description }}</p>@endif
                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-krem-tua pt-4 text-sm">
                    @if ($partner->period)<span class="text-slate-500"><x-icon name="calendar" class="mr-1 inline size-4" />{{ $partner->period }}</span>@endif
                    @if ($partner->url)
                        <a href="{{ $partner->url }}" target="_blank" rel="noopener nofollow" class="inline-flex items-center gap-1 font-bold text-brand-800 hover:text-brand-600">Kunjungi <x-icon name="external-link" class="size-4" /></a>
                    @endif
                </div>
            </x-site.card>
        @endforeach
    </div>
@endif
