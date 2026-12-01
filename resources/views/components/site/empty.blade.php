{{-- Keadaan kosong yang ramah untuk halaman publik. --}}
@props(['icon' => 'sparkles', 'title', 'text' => null])
<div {{ $attributes->class(['flex flex-col items-center rounded-3xl border border-dashed border-brand-200 bg-krem/60 px-6 py-14 text-center']) }}>
    <span class="relative flex size-20 items-center justify-center rounded-full bg-white text-brand-600 ring-1 ring-krem-tua">
        <span class="absolute -inset-2 rounded-full border border-dashed border-brand-200" aria-hidden="true"></span>
        <x-icon :name="$icon" class="size-9" />
    </span>
    <p class="mt-6 font-display text-xl font-semibold text-tinta">{{ $title }}</p>
    @if ($text)<p class="mt-2 max-w-md text-slate-600">{{ $text }}</p>@endif
    @if ($slot->isNotEmpty())<div class="mt-6">{{ $slot }}</div>@endif
</div>
