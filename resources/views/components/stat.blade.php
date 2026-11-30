@props(['label', 'value', 'icon' => 'chart-column', 'color' => 'brand', 'hint' => null, 'href' => null])
@php
    $tones = [
        'brand' => 'bg-brand-50 text-brand-700',
        'mentari' => 'bg-mentari-soft text-amber-700',
        'jambu' => 'bg-jambu-soft text-jambu',
        'langit' => 'bg-langit-soft text-langit',
        'rose' => 'bg-rose-50 text-rose-600',
        'violet' => 'bg-violet-50 text-violet-600',
    ];
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" wire:navigate @endif {{ $attributes->merge(['class' => 'card flex items-center gap-4 p-5'.($href ? ' transition hover:border-brand-200' : '')]) }}>
    <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl {{ $tones[$color] ?? $tones['brand'] }}">
        <x-icon :name="$icon" class="size-6" />
    </span>
    <span class="min-w-0">
        <span class="block text-sm text-slate-500">{{ $label }}</span>
        <span class="block font-display text-2xl font-semibold leading-tight text-tinta">{{ $value }}</span>
        @if ($hint)<span class="block truncate text-xs text-slate-400">{{ $hint }}</span>@endif
    </span>
</{{ $tag }}>
