@props(['type' => 'info', 'icon' => null])
@php
    $map = [
        'info' => ['bg-langit-soft/60 text-sky-900 border-sky-200', 'info'],
        'success' => ['bg-brand-50 text-brand-900 border-brand-200', 'circle-check'],
        'warning' => ['bg-mentari-soft/70 text-amber-900 border-amber-200', 'triangle-alert'],
        'danger' => ['bg-rose-50 text-rose-900 border-rose-200', 'circle-alert'],
    ];
    [$cls, $defaultIcon] = $map[$type] ?? $map['info'];
@endphp
<div {{ $attributes->merge(['class' => "flex gap-3 rounded-2xl border p-4 text-sm $cls"]) }}>
    <x-icon :name="$icon ?? $defaultIcon" class="mt-0.5 size-5" />
    <div class="min-w-0 flex-1">{{ $slot }}</div>
</div>
