@props(['placeholder' => 'Cari...'])
<div {{ $attributes->only('class')->merge(['class' => 'relative']) }}>
    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
    <input type="search" placeholder="{{ $placeholder }}" {{ $attributes->except('class') }} class="form-control pl-10">
</div>
