@props(['label' => null, 'hint' => null, 'rows' => 3, 'required' => false])
@php $model = $attributes->wire('model')->value(); $id = $attributes->get('id', $model ?: uniqid('f')); @endphp
<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="form-label">{{ $label }} @if ($required)<span class="text-rose-500">*</span>@endif</label>
    @endif
    <textarea id="{{ $id }}" rows="{{ $rows }}" {{ $attributes->except(['class', 'id'])->class(['form-control', 'is-invalid' => $model && $errors->has($model)]) }}></textarea>
    @if ($model)
        @error($model)<p class="form-error">{{ $message }}</p>@enderror
    @endif
    @if ($hint)<p class="form-hint">{{ $hint }}</p>@endif
</div>
