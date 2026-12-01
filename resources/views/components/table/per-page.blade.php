@props(['table'])
<label class="flex items-center gap-2 text-xs font-medium text-slate-500">
    <span class="hidden sm:inline">Baris</span>
    <select wire:model.live="perPage" class="form-control w-auto py-2 pr-8" aria-label="Jumlah baris per halaman">
        @foreach ($table->perPageOptions as $option)
            <option value="{{ $option }}">{{ $option }}</option>
        @endforeach
    </select>
</label>
