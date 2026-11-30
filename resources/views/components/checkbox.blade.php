@props(['label' => null, 'description' => null])
<label {{ $attributes->only('class')->merge(['class' => 'flex cursor-pointer items-start gap-3']) }}>
    <input type="checkbox" {{ $attributes->except('class') }} class="mt-0.5 size-4 rounded border-slate-300 text-brand-600 accent-brand-700 focus:ring-brand-500">
    <span>
        <span class="block text-sm font-semibold text-slate-700">{{ $label ?? $slot }}</span>
        @if ($description)<span class="block text-xs text-slate-500">{{ $description }}</span>@endif
    </span>
</label>
