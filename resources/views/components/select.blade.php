@props(['label' => null, 'hint' => null, 'options' => [], 'placeholder' => null, 'required' => false])
@php $model = $attributes->wire('model')->value(); $id = $attributes->get('id', $model ?: uniqid('f')); @endphp
<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="form-label">{{ $label }} @if ($required)<span class="text-rose-500">*</span>@endif</label>
    @endif
    <select id="{{ $id }}" {{ $attributes->except(['class', 'id'])->class(['form-control pr-9', 'is-invalid' => $model && $errors->has($model)]) }}>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $value => $text)
            <option value="{{ $value }}">{{ $text }}</option>
        @endforeach
        {{ $slot }}
    </select>
    @if ($model)
        @error($model)<p class="form-error">{{ $message }}</p>@enderror
    @endif
    @if ($hint)<p class="form-hint">{{ $hint }}</p>@endif
</div>
