<section class="relative overflow-hidden bg-kabut">
    <div class="pointer-events-none absolute inset-y-0 right-0 w-1/2 bg-kawung opacity-[0.08]"></div>
    <div class="relative mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-18">
        <h1 class="max-w-3xl font-display text-4xl font-semibold text-brand-900 sm:text-5xl">{{ $heading }}</h1>
        @isset($lead)<p class="mt-4 max-w-2xl text-lg text-slate-600">{{ $lead }}</p>@endisset
    </div>
</section>
