@props(['name' => '', 'src' => null, 'size' => 'size-9'])
@php
    $palette = ['bg-brand-100 text-brand-800', 'bg-mentari-soft text-amber-800', 'bg-jambu-soft text-rose-700', 'bg-langit-soft text-sky-800', 'bg-violet-100 text-violet-800'];
    $tone = $palette[crc32((string) $name) % count($palette)];
@endphp
@if ($src)
    <img src="{{ $src }}" alt="{{ $name }}" {{ $attributes->merge(['class' => "$size shrink-0 rounded-full object-cover"]) }}>
@else
    <span {{ $attributes->merge(['class' => "$size $tone inline-flex shrink-0 items-center justify-center rounded-full text-xs font-bold"]) }}>{{ initials($name) }}</span>
@endif
