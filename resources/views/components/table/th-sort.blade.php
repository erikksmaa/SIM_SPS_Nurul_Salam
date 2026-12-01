{{-- Judul kolom yang bisa diklik untuk mengurutkan naik/turun. --}}
@props(['table', 'column'])
@php
    $active = $table->isSortedBy($column);
    $ascending = $active && $table->direction === 'asc';
@endphp
<th {{ $attributes }} aria-sort="{{ $active ? ($ascending ? 'ascending' : 'descending') : 'none' }}">
    <button type="button" wire:click="sortBy('{{ $column }}')" @class(['group inline-flex items-center gap-1 font-semibold transition hover:text-tinta', 'text-brand-700' => $active])>
        {{ $slot }}
        <x-icon :name="$active ? ($ascending ? 'arrow-up' : 'arrow-down') : 'arrow-up-down'" @class(['size-3.5', 'opacity-40 group-hover:opacity-80' => ! $active]) />
    </button>
</th>
