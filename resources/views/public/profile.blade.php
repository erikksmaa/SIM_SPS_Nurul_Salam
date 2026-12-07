{{-- Halaman Profil website: satu hero buku tulis dengan tab pil, isi per tab di resources/views/public/profile/*. --}}
@php
    $tabItems = collect($tabs)->map(fn ($item, $slug) => ['label' => $item[1], 'href' => route($item[0]), 'active' => $slug === $tab])->values()->all();
@endphp
<x-layouts.public :title="$tabs[$tab][1].' — Profil'" :description="setting('motto') ?: setting('hero_subtitle')">
    <x-site.page-hero :title="'Profil '.setting('school_name')" :lead="setting('motto') ?: setting('hero_subtitle')"
                      :breadcrumbs="['Profil' => route('profile.history')]" :current="$tabs[$tab][1]">
        <x-site.tabs-pill :items="$tabItems" fade="from-kertas" label="Bagian profil sekolah" />
    </x-site.page-hero>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8 lg:py-14">
        @include('public.profile.'.$tab)
    </div>
</x-layouts.public>
