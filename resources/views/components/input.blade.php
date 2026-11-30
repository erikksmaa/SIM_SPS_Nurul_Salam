@props(['label' => null, 'hint' => null, 'type' => 'text', 'required' => false, 'prefix' => null])
@php $model = $attributes->wire('model')->value(); $id = $attributes->get('id', $model ?: uniqid('f')); @endphp
<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="form-label">{{ $label }} @if ($required)<span class="text-rose-500">*</span>@endif</label>
    @endif
    <div class="relative">
        @if ($prefix)
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-semibold text-slate-400">{{ $prefix }}</span>
        @endif
        <input id="{{ $id }}" type="{{ $type }}" {{ $attributes->except(['class', 'id'])->class(['form-control', 'pl-10' => $prefix, 'is-invalid' => $model && $errors->has($model)]) }}>
    </div>
    @if ($model)
        @error($model)<p class="form-error">{{ $message }}</p>@enderror
    @endif
    @if ($hint)<p class="form-hint">{{ $hint }}</p>@endif
</div>
