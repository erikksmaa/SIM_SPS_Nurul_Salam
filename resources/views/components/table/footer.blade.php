{{-- "Menampilkan 1–25 dari 128" + navigasi halaman. --}}
@props(['rows', 'bordered' => true])
@if ($rows->total() > 0)
    @php
        $current = $rows->currentPage();
        $last = $rows->lastPage();
        $pages = collect([1, $current - 1, $current, $current + 1, $last])->filter(fn ($p) => $p >= 1 && $p <= $last)->unique()->sort()->values();
        $pageName = $rows->getPageName();
    @endphp
    <div {{ $attributes->merge(['class' => 'flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-sm'.($bordered ? ' border-t border-slate-100' : '')]) }}>
        <p class="text-slate-500">Menampilkan <span class="font-semibold text-tinta">{{ $rows->firstItem() }}–{{ $rows->lastItem() }}</span> dari <span class="font-semibold text-tinta">{{ $rows->total() }}</span></p>
        @if ($last > 1)
            <nav class="flex items-center gap-1" aria-label="Navigasi halaman">
                <button type="button" class="btn-icon disabled:opacity-40" wire:click="previousPage('{{ $pageName }}')" @disabled($current === 1) aria-label="Halaman sebelumnya"><x-icon name="chevron-left" class="size-4" /></button>
                @foreach ($pages as $i => $page)
                    @if ($i > 0 && $page - $pages[$i - 1] > 1)<span class="px-1 text-slate-400" aria-hidden="true">…</span>@endif
                    <button type="button" wire:click="gotoPage({{ $page }}, '{{ $pageName }}')" @if ($page === $current) aria-current="page" @endif
                            @class(['min-w-9 rounded-lg px-2 py-1.5 text-sm font-semibold transition', 'bg-brand-700 text-white' => $page === $current, 'text-slate-600 hover:bg-slate-100' => $page !== $current])>{{ $page }}</button>
                @endforeach
                <button type="button" class="btn-icon disabled:opacity-40" wire:click="nextPage('{{ $pageName }}')" @disabled($current === $last) aria-label="Halaman berikutnya"><x-icon name="chevron-right" class="size-4" /></button>
            </nav>
        @endif
    </div>
@endif
