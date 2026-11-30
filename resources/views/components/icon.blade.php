@props(['name', 'class' => 'size-5'])
{!! \App\Support\Icon::svg($name, $attributes->merge(['class' => $class.' shrink-0', 'aria-hidden' => 'true'])->toHtml()) !!}
