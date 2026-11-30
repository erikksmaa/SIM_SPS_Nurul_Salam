@props(['variant' => 'primary', 'size' => null, 'icon' => null, 'href' => null, 'type' => 'button'])
@php
    $classes = 'btn btn-'.$variant.($size ? ' btn-'.$size : '');
    $target = $attributes->wire('click')->value() ?: $attributes->get('wire:target');
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-icon :name="$icon" class="size-4" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}
        @if ($target) wire:loading.attr="disabled" @endif
        @if ($target && ! $attributes->has('wire:target')) wire:target="{{ $target }}" @endif>
        @if ($icon)
            <x-icon :name="$icon" class="size-4" :wire:loading.remove="(bool) $target" :wire:target="$target" />
        @endif
        @if ($target)
            <x-icon name="loader-circle" class="size-4 animate-spin" wire:loading wire:target="{{ $target }}" />
        @endif
        {{ $slot }}
    </button>
@endif
