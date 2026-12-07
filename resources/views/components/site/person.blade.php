{{--
    Foto orang, atau avatar inisial berwarna pastel bila belum ada foto. Warna dipilih dari nama sehingga
    orang yang sama selalu berwarna sama.

    Pemakaian: <x-site.person :name="$employee->user->name" :photo="$url" size="lg" />
    size: sm (40px) | md (56px) | lg (80px) | xl (128px) | fill (mengisi wadah, mis. kartu foto besar)
    shape: circle (bawaan) | square (sudut membulat, untuk kartu foto besar)
--}}
@props(['name', 'photo' => null, 'size' => 'md', 'shape' => 'circle'])
@php
    $sizes = ['sm' => 'size-10 text-sm', 'md' => 'size-14 text-base', 'lg' => 'size-20 text-xl', 'xl' => 'size-32 text-3xl', 'fill' => 'size-full text-3xl sm:text-6xl'];
    $palette = [
        'bg-mentari-soft text-amber-800',
        'bg-langit-soft text-sky-800',
        'bg-jambu-soft text-rose-700',
        'bg-[#e9efe6] text-[#3d6646]',
        'bg-violet-100 text-violet-700',
        'bg-brand-100 text-brand-800',
    ];
    $tone = $palette[abs(crc32(\Illuminate\Support\Str::lower(trim($name)))) % count($palette)];
    $form = $shape === 'square' ? 'rounded-3xl' : 'rounded-full ring-4 ring-white';
@endphp
@if ($photo)
    <img src="{{ $photo }}" alt="{{ $name }}" {{ $attributes->class(['shrink-0 object-cover', $form, $sizes[$size] ?? $sizes['md']]) }} loading="lazy">
@else
    <span {{ $attributes->class(['flex shrink-0 items-center justify-center font-display font-bold', $form, $sizes[$size] ?? $sizes['md'], $tone]) }}
          role="img" aria-label="{{ $name }}">{{ initials($name) }}</span>
@endif
