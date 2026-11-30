<x-layouts.public title="Pertanyaan Umum">
    @include('public.partials.page-hero', ['heading' => 'Pertanyaan yang sering diajukan'])

    <section class="py-16">
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            @include('public.partials.faq-list', ['faqs' => $faqs])
            <p class="mt-10 text-center text-slate-600">Pertanyaan Anda belum terjawab? <a href="{{ route('contact') }}" class="font-semibold text-brand-700 underline underline-offset-4">Kirim pesan ke sekolah</a>.</p>
        </div>
    </section>
</x-layouts.public>
