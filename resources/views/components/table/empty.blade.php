{{-- Baris kosong tabel: membedakan "belum ada data" dengan "tidak ada yang cocok dengan filter". --}}
@props(['table', 'colspan' => 1, 'icon' => 'inbox', 'title' => 'Belum ada data', 'text' => null, 'row' => true])
@php $filtered = $table->chips !== []; @endphp
@if ($row)<tr class="hover:bg-transparent"><td colspan="{{ $colspan }}">@endif
<x-empty :icon="$filtered ? 'search' : $icon" :title="$filtered ? 'Tidak ada data yang cocok' : $title" :text="$filtered ? 'Coba ubah atau hapus sebagian filter.' : $text">
    @if ($filtered)<x-button variant="secondary" size="sm" icon="rotate-ccw" wire:click="resetFilters">Reset filter</x-button>@endif
</x-empty>
@if ($row)</td></tr>@endif
