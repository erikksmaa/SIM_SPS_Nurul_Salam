{{--
    Input berkas. Untuk pratinjau, kirim berkas sementaranya: <x-file-input wire:model="photo" :file="$photo" />.
    Pratinjau hanya dibuat untuk gambar yang bisa dipratinjau (lihat App\Support\UploadPreview);
    berkas lain (HEIC, PDF, dll.) ditampilkan namanya saja.
--}}
@props(['label' => null, 'hint' => 'JPG, PNG atau PDF, maks. 2 MB', 'accept' => 'image/*,application/pdf', 'preview' => null, 'file' => null])
@php
    $model = $attributes->wire('model')->value();
    $previewUrl = $preview ?? \App\Support\UploadPreview::url($file);
    $fileName = \App\Support\UploadPreview::name($file);
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<span class="form-label">{{ $label }}</span>@endif
    <label class="flex cursor-pointer items-center gap-4 rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/50 p-4 transition hover:border-brand-300 hover:bg-brand-50/40">
        @if ($previewUrl)
            <img src="{{ $previewUrl }}" alt="" class="size-14 rounded-lg object-cover">
        @else
            <span class="flex size-12 items-center justify-center rounded-xl bg-white text-brand-600 shadow-xs">
                <x-icon :name="$fileName ? 'file' : 'upload'" class="size-5" wire:loading.remove wire:target="{{ $model }}" />
                <x-icon name="loader-circle" class="size-5 animate-spin" wire:loading wire:target="{{ $model }}" />
            </span>
        @endif
        <span class="min-w-0 text-sm">
            <span class="block truncate font-semibold text-slate-700">{{ $fileName ?? 'Pilih berkas' }}</span>
            <span class="block text-xs text-slate-500">{{ $fileName ? 'Klik untuk mengganti berkas' : $hint }}</span>
        </span>
        <input type="file" accept="{{ $accept }}" {{ $attributes->except(['class', 'file']) }} class="sr-only">
    </label>
    @error($model)<p class="form-error">{{ $message }}</p>@enderror
</div>
