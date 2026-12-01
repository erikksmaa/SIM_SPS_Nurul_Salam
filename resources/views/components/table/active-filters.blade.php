{{-- Chip filter aktif (hapus satu per satu) + tombol Reset. --}}
@props(['table'])
@if ($table->chips !== [] || $table->isModified)
    <div class="flex flex-wrap items-center gap-2" aria-label="Filter aktif">
        @foreach ($table->chips as $key => $text)
            <span wire:key="chip-{{ $key }}" class="inline-flex items-center gap-1 rounded-full bg-brand-50 py-1 pr-1 pl-3 text-xs font-semibold text-brand-800 ring-1 ring-brand-200 ring-inset">
                {{ $text }}
                <button type="button" wire:click="removeFilter('{{ $key }}')" class="rounded-full p-0.5 transition hover:bg-brand-100" aria-label="Hapus filter {{ $text }}">
                    <x-icon name="x" class="size-3.5" />
                </button>
            </span>
        @endforeach
        @if ($table->isModified)
            <button type="button" wire:click="resetFilters" class="inline-flex items-center gap-1 rounded-full px-2 py-1 text-xs font-semibold text-brand-700 hover:bg-brand-50">
                <x-icon name="rotate-ccw" class="size-3.5" /> Reset
            </button>
        @endif
    </div>
@endif
