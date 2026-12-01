{{-- Baris alat tabel data: cari, tombol filter (HP), urutan (opsional), slot aksi (mis. ekspor), jumlah baris; lalu panel filter & chip filter aktif. --}}
@props(['table', 'sortMenu' => false, 'bordered' => true, 'perPage' => true])
@php
    $search = $table->search();
    $hasPanel = $table->panelFilters() !== [];
    $activeCount = $table->activePanelCount();
@endphp
<div x-data="{ filtersOpen: false }" {{ $attributes->merge(['class' => 'space-y-3 px-5 py-4'.($bordered ? ' border-b border-slate-100' : '')]) }}>
    <div class="flex flex-wrap items-center gap-2">
        @if ($search)
            <x-search wire:model.live.debounce.400ms="filter.{{ $search->key }}" :placeholder="$search->placeholderText()" aria-label="{{ $search->placeholderText() }}" class="min-w-40 flex-1 sm:max-w-xs" />
        @endif
        @if ($hasPanel)
            <button type="button" class="btn btn-secondary lg:hidden" x-on:click="filtersOpen = ! filtersOpen" x-bind:aria-expanded="filtersOpen" aria-controls="table-filters">
                <x-icon name="sliders-horizontal" class="size-4" /> Filter
                @if ($activeCount)<span class="rounded-full bg-brand-700 px-1.5 text-[11px] leading-5 text-white">{{ $activeCount }}</span>@endif
            </button>
        @endif
        @if ($sortMenu)
            <x-table.sort-select :table="$table" />
        @endif
        <div class="ml-auto flex flex-wrap items-center gap-2">
            {{ $slot }}
            @if ($perPage)<x-table.per-page :table="$table" />@endif
        </div>
    </div>
    @if ($hasPanel)
        <x-table.filters :table="$table" />
    @endif
    <x-table.active-filters :table="$table" />
</div>
