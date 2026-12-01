@props(['label', 'value', 'icon' => 'chart-column', 'color' => 'brand', 'hint' => null, 'href' => null])
@php
    $tones = [
        'brand' => ['bar' => 'bg-brand-700', 'icon' => 'bg-brand-50 text-brand-700'],
        'mentari' => ['bar' => 'bg-mentari', 'icon' => 'bg-mentari-soft text-amber-700'],
        'jambu' => ['bar' => 'bg-jambu', 'icon' => 'bg-jambu-soft text-jambu'],
        'langit' => ['bar' => 'bg-langit', 'icon' => 'bg-langit-soft text-langit'],
        'rose' => ['bar' => 'bg-rose-500', 'icon' => 'bg-rose-50 text-rose-600'],
        'violet' => ['bar' => 'bg-violet-500', 'icon' => 'bg-violet-50 text-violet-600'],
    ];
    $tone = $tones[$color] ?? $tones['brand'];
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" wire:navigate @endif {{ $attributes->merge(['class' => 'card flex items-stretch overflow-hidden'.($href ? ' transition hover:-translate-y-0.5 hover:border-brand-200' : '')]) }}>
    <span class="w-1.5 shrink-0 self-stretch rounded-l-2xl {{ $tone['bar'] }}" aria-hidden="true"></span>
    <span class="flex min-w-0 flex-1 items-center gap-4 p-5">
        <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl {{ $tone['icon'] }}">
            <x-icon :name="$icon" class="size-6" />
        </span>
        <span class="min-w-0 flex-1 text-right">
            <span class="block truncate text-sm text-slate-500">{{ $label }}</span>
            <span class="block font-display text-3xl font-semibold leading-tight text-tinta">{{ $value }}</span>
            @if ($hint)<span class="block truncate text-xs text-slate-400">{{ $hint }}</span>@endif
        </span>
    </span>
</{{ $tag }}>
