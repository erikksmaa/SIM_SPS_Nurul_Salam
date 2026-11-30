@props(['color' => 'slate', 'dot' => false])
@php
    $colors = [
        'slate' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'teal' => 'bg-teal-50 text-teal-700 ring-teal-200',
        'sky' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'violet' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'orange' => 'bg-orange-50 text-orange-700 ring-orange-200',
        'rose' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'pink' => 'bg-pink-50 text-pink-700 ring-pink-200',
        'brand' => 'bg-brand-50 text-brand-700 ring-brand-200',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset '.($colors[$color] ?? $colors['slate'])]) }}>
    @if ($dot)<span class="size-1.5 rounded-full bg-current"></span>@endif
    {{ $slot }}
</span>
