{{-- Panel filter sesuai tipe data. Desktop: selalu tampil; HP: dibuka lewat tombol "Filter" di toolbar. --}}
@props(['table'])
<div id="table-filters" class="grid gap-3 max-lg:hidden sm:grid-cols-2 lg:grid-cols-4 2xl:grid-cols-5" x-bind:class="{ 'max-lg:hidden': ! filtersOpen }">
    @foreach ($table->panelFilters() as $filter)
        @switch($filter->type)
            @case(\App\Support\Table\Filter::SELECT)
                <x-select wire:model.live="filter.{{ $filter->key }}" :label="$filter->label" :options="$filter->options()" :placeholder="$filter->placeholderText()" wire:key="f-{{ $filter->key }}" />
                @break
            @case(\App\Support\Table\Filter::BOOLEAN)
                @php $on = ($table->state[$filter->key] ?? '') === '1'; @endphp
                <div wire:key="f-{{ $filter->key }}" class="flex items-end">
                    <button type="button" wire:click="$set('filter.{{ $filter->key }}', '{{ $on ? '' : '1' }}')" aria-pressed="{{ $on ? 'true' : 'false' }}"
                            @class(['btn w-full justify-start border', 'border-brand-300 bg-brand-50 text-brand-800' => $on, 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' => ! $on])>
                        <x-icon :name="$on ? 'circle-check' : 'circle'" class="size-4" /> {{ $filter->label }}
                    </button>
                </div>
                @break
            @case(\App\Support\Table\Filter::DATE_RANGE)
            @case(\App\Support\Table\Filter::NUMBER_RANGE)
                @php
                    [$from, $to] = $filter->stateKeys();
                    $isDate = $filter->type === \App\Support\Table\Filter::DATE_RANGE;
                @endphp
                <fieldset wire:key="f-{{ $filter->key }}" @class(['sm:col-span-2' => $isDate])>
                    <legend class="form-label">{{ $filter->label }}</legend>
                    <div class="grid grid-cols-2 gap-2">
                        @if ($isDate)
                            <input type="date" wire:model.live="filter.{{ $from }}" class="form-control" aria-label="{{ $filter->label }} dari">
                            <input type="date" wire:model.live="filter.{{ $to }}" class="form-control" aria-label="{{ $filter->label }} sampai">
                        @else
                            <input type="number" min="0" inputmode="numeric" wire:model.live.debounce.500ms="filter.{{ $from }}" placeholder="Min" class="form-control" aria-label="{{ $filter->label }} minimal">
                            <input type="number" min="0" inputmode="numeric" wire:model.live.debounce.500ms="filter.{{ $to }}" placeholder="Maks" class="form-control" aria-label="{{ $filter->label }} maksimal">
                        @endif
                    </div>
                </fieldset>
                @break
        @endswitch
    @endforeach
</div>
