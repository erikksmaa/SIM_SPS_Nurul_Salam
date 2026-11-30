@props(['icon' => 'inbox', 'title' => 'Belum ada data', 'text' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-14 text-center']) }}>
    <span class="mb-4 flex size-16 items-center justify-center rounded-[1.5rem_1.5rem_1.5rem_0.5rem] bg-brand-50 text-brand-500">
        <x-icon :name="$icon" class="size-7" />
    </span>
    <p class="font-display text-lg font-semibold text-tinta">{{ $title }}</p>
    @if ($text)<p class="mt-1 max-w-sm text-sm text-slate-500">{{ $text }}</p>@endif
    @if ($slot->isNotEmpty())<div class="mt-5">{{ $slot }}</div>@endif
</div>
