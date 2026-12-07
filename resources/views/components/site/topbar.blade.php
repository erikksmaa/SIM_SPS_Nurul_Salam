{{-- Strip info atas (tema Cokelat hangat): titik madu + info PPDB di kiri, kontak & jam di kanan --}}
@php $openPeriod = \App\Models\PpdbPeriod::open(); @endphp
<div class="border-b border-kakao-garis bg-kakao text-xs font-bold text-latte sm:text-sm">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-2 sm:px-6 sm:py-2.5 lg:px-8">
        @if ($openPeriod)
            <a href="{{ route('ppdb.info') }}" class="flex min-w-0 items-center gap-2.5 text-krim hover:text-madu">
                <span class="relative flex size-2.5 shrink-0"><span class="absolute inset-0 animate-ping rounded-full bg-madu/70 motion-reduce:hidden"></span><span class="relative size-2.5 rounded-full bg-madu"></span></span>
                <span class="truncate">{{ $openPeriod->name }} dibuka s.d. {{ tanggal($openPeriod->end_date) }}</span>
            </a>
        @else
            <p class="flex min-w-0 items-center gap-2.5">
                <span class="size-2.5 shrink-0 rounded-full bg-madu"></span>
                <span class="truncate">{{ setting('level', 'Pendidikan Anak Usia Dini') }} · Sidodadi, Kedungwuni</span>
            </p>
        @endif
        <div class="hidden shrink-0 items-center gap-6 lg:flex">
            @if (setting('phone'))<span class="flex items-center gap-2"><x-icon name="phone" class="size-3.5 text-madu" /> {{ setting('phone') }}</span>@endif
            @if (setting('opening_hours'))<span class="flex items-center gap-2"><x-icon name="clock" class="size-3.5 text-madu" /> {{ setting('opening_hours') }}</span>@endif
        </div>
    </div>
</div>
