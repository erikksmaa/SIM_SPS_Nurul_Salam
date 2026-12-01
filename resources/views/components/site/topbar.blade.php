{{-- Strip info PPDB + kapsul kontak coklat (gaya asli SPS Nurul Salam — jangan diganti) --}}
@php $openPeriod = \App\Models\PpdbPeriod::open(); @endphp
<div class="relative bg-cream">
    <div class="flex items-stretch justify-between gap-4 pr-4 pl-4 sm:pr-6 sm:pl-6 lg:pr-0 lg:pl-[max(2rem,calc((100%-80rem)/2+2rem))]">
        @if ($openPeriod)
            <a href="{{ route('ppdb.info') }}" class="flex min-w-0 items-center gap-2 py-2.5 text-xs font-semibold text-tinta hover:text-brand-700 sm:text-sm">
                <x-icon name="sparkles" class="size-4 text-amber-600" />
                <span class="truncate">{{ $openPeriod->name }} dibuka s.d. {{ tanggal($openPeriod->end_date) }} — daftarkan Ananda secara online.</span>
            </a>
        @else
            <p class="flex min-w-0 items-center gap-2 py-2.5 text-xs font-semibold text-slate-600 sm:text-sm">
                <x-icon name="sparkles" class="size-4 text-amber-600" />
                <span class="truncate">{{ setting('level', 'Pendidikan Anak Usia Dini') }} · Sidodadi, Kedungwuni</span>
            </p>
        @endif
        <div class="hidden shrink-0 items-center gap-6 rounded-bl-2xl bg-brand-600 px-7 py-2.5 text-xs font-medium text-white lg:flex">
            @if (setting('phone'))<span class="flex items-center gap-2"><x-icon name="phone" class="size-3.5 text-mentari" /> {{ setting('phone') }}</span>@endif
            @if (setting('opening_hours'))<span class="flex items-center gap-2"><x-icon name="clock" class="size-3.5 text-mentari" /> {{ setting('opening_hours') }}</span>@endif
            <span class="flex items-center gap-2"><x-icon name="map-pin" class="size-3.5 text-mentari" /> Sidodadi, Kedungwuni</span>
        </div>
    </div>
</div>
