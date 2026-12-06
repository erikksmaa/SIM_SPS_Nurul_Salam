<div class="divide-y divide-krem-tua rounded-3xl border border-krem-tua bg-white" x-data="{ open: 0 }">
    @foreach ($faqs as $i => $faq)
        <div id="faq-{{ $faq->id }}" class="scroll-mt-28">
            <button type="button" class="flex w-full items-center justify-between gap-4 p-5 text-left" x-on:click="open = open === {{ $i }} ? null : {{ $i }}" :aria-expanded="open === {{ $i }}">
                <span class="font-semibold text-tinta">{{ $faq->question }}</span>
                <x-icon name="plus" class="size-5 text-brand-600 transition" ::class="open === {{ $i }} && 'rotate-45'" />
            </button>
            <div x-show="open === {{ $i }}" x-collapse x-cloak class="px-5 pb-5 leading-relaxed text-slate-600">{{ $faq->answer }}</div>
        </div>
    @endforeach
</div>
