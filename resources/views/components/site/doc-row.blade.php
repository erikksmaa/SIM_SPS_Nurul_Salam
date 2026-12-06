{{--
    Baris dokumen yang bisa diunduh: badge jenis berkas, judul, keterangan, tombol pil "Unduh".

    Pemakaian: <x-site.doc-row title="Kalender Pendidikan 2026/2027" :href="$url" type="pdf" :updated="$doc->updated_at" :downloads="40" />
--}}
@props(['title', 'href', 'type' => 'pdf', 'updated' => null, 'downloads' => null, 'meta' => null])
@php
    $type = strtolower($type);
    $badge = match ($type) {
        'pdf' => ['PDF', 'bg-rose-50 text-rose-600 ring-rose-100'],
        'doc', 'docx' => ['DOC', 'bg-langit-soft text-sky-700 ring-sky-100'],
        'xls', 'xlsx' => ['XLS', 'bg-emerald-50 text-emerald-700 ring-emerald-100'],
        'jpg', 'jpeg', 'png', 'webp' => ['IMG', 'bg-mentari-soft text-amber-700 ring-amber-100'],
        default => [strtoupper(substr($type, 0, 4)), 'bg-krem text-brand-700 ring-krem-tua'],
    };
    $details = array_filter([
        $updated ? 'Diperbarui '.tanggal($updated, 'd M Y') : null,
        $downloads !== null ? $downloads.' kali diunduh' : null,
        $meta,
    ]);
@endphp
<div {{ $attributes->class(['flex items-center gap-4 rounded-3xl border border-krem-tua bg-white p-4 transition hover:border-brand-200 sm:p-5']) }}>
    <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl text-xs font-bold ring-1 {{ $badge[1] }}" aria-hidden="true">{{ $badge[0] }}</span>
    <div class="min-w-0 flex-1">
        <p class="font-semibold text-tinta">{{ $title }}</p>
        @if ($details)<p class="mt-0.5 text-sm text-slate-500">{{ implode(' · ', $details) }}</p>@endif
    </div>
    <a href="{{ $href }}" class="btn-outline-pill shrink-0 border-krem-tua px-3.5 sm:px-4" aria-label="Unduh {{ $title }}">
        <x-icon name="download" class="size-4" /> <span class="hidden sm:inline">Unduh</span>
    </a>
</div>
