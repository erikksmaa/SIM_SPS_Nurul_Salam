<x-layouts.public title="Pertanyaan Umum" description="Jawaban atas pertanyaan yang sering diajukan seputar pendaftaran, kegiatan belajar, portal orang tua, dan pembayaran.">
    <x-site.page-hero title="Pertanyaan umum" lead="Jawaban singkat untuk pertanyaan yang paling sering diajukan Ayah dan Bunda." :breadcrumbs="['Kontak' => route('contact')]">
        @if ($topics->count() > 1)
            <nav class="flex flex-wrap gap-2" aria-label="Topik pertanyaan">
                @foreach ($topics as $topic => $faqs)
                    <x-site.chip-filter :label="$topic" :count="$faqs->count()" :href="'#topik-'.\Illuminate\Support\Str::slug($topic)" />
                @endforeach
            </nav>
        @endif
    </x-site.page-hero>

    <section class="py-8 sm:py-12 lg:py-14">
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            @forelse ($topics as $topic => $faqs)
                <section id="topik-{{ \Illuminate\Support\Str::slug($topic) }}" class="scroll-mt-28 {{ $loop->first ? '' : 'mt-12' }}">
                    <h2 class="font-display text-2xl font-bold text-tinta">{{ $topic }}</h2>
                    <div class="mt-5">@include('public.partials.faq-list', ['faqs' => $faqs])</div>
                </section>
            @empty
                <x-site.empty icon="circle-help" title="Belum ada pertanyaan umum" />
            @endforelse

            <x-site.card :hover="false" class="mt-14 flex flex-col items-start gap-4 bg-krem p-6 sm:flex-row sm:items-center sm:justify-between sm:p-7">
                <div>
                    <p class="font-display text-xl font-bold text-tinta">Pertanyaan Anda belum terjawab?</p>
                    <p class="text-slate-600">Kirim pesan, kami balas melalui WhatsApp atau email.</p>
                </div>
                <a href="{{ route('contact') }}" class="btn-dark-pill shrink-0">Hubungi kami</a>
            </x-site.card>
        </div>
    </section>
</x-layouts.public>
