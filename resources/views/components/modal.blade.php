@props(['title' => null, 'maxWidth' => 'max-w-lg'])
{{-- Pemakaian: <x-modal wire:model="showForm" title="...">...<x-slot:footer>...</x-slot:footer></x-modal> --}}
@php $model = $attributes->wire('model')->value(); @endphp
<div x-data="{ open: $wire.entangle('{{ $model }}') }" x-show="open" x-cloak
     x-on:keydown.escape.window="open = false"
     class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
    <div x-show="open" x-transition.opacity class="fixed inset-0 bg-tinta/40 backdrop-blur-[2px]" x-on:click="open = false"></div>
    <div class="relative flex min-h-full items-end justify-center p-4 sm:items-center">
        <div x-show="open"
             x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 translate-y-4"
             class="relative w-full {{ $maxWidth }} rounded-3xl bg-white shadow-2xl shadow-tinta/10">
            @if ($title)
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h3 class="font-display text-lg font-semibold">{{ $title }}</h3>
                    <button type="button" class="btn-icon" x-on:click="open = false" aria-label="Tutup"><x-icon name="x" class="size-5" /></button>
                </div>
            @endif
            <div class="max-h-[70vh] overflow-y-auto px-6 py-5">{{ $slot }}</div>
            @isset($footer)
                <div class="flex flex-wrap justify-end gap-2 rounded-b-3xl border-t border-slate-100 bg-slate-50/60 px-6 py-4">{{ $footer }}</div>
            @endisset
        </div>
    </div>
</div>
