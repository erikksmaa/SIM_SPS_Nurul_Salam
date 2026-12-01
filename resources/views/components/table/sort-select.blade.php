{{-- Pilihan urutan untuk tampilan kartu (tanpa judul kolom). --}}
@props(['table'])
<select x-on:change="$wire.sortUsing($event.target.value)" class="form-control w-auto py-2 pr-8" aria-label="Urutkan">
    @foreach ($table->sortable as $column => $label)
        @php $isDate = (bool) preg_match('/(_at|date|tanggal)$/', $column); @endphp
        @foreach (['desc', 'asc'] as $direction)
            <option value="{{ $column }}:{{ $direction }}" @selected($table->sort === $column && $table->direction === $direction)>
                {{ $label }} · {{ $isDate ? ($direction === 'desc' ? 'terbaru' : 'terlama') : ($direction === 'asc' ? 'A–Z' : 'Z–A') }}
            </option>
        @endforeach
    @endforeach
</select>
