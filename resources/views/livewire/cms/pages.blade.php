<div>
    <x-page-header title="FAQ & testimoni" subtitle="Konten pendukung halaman PPDB, FAQ, dan beranda." />
    <div class="grid gap-6 xl:grid-cols-2">
        <x-card title="Pertanyaan umum (FAQ)" :padding="false">
            <ul class="divide-y divide-slate-100">
                @foreach ($faqs as $f)
                    <li class="flex gap-3 px-5 py-3" wire:key="f-{{ $f->id }}">
                        <div class="flex flex-col">
                            <button type="button" class="text-slate-400 hover:text-tinta" wire:click="moveFaq({{ $f->id }}, -1)" aria-label="Naik"><x-icon name="chevron-up" class="size-4" /></button>
                            <button type="button" class="text-slate-400 hover:text-tinta" wire:click="moveFaq({{ $f->id }}, 1)" aria-label="Turun"><x-icon name="chevron-down" class="size-4" /></button>
                        </div>
                        <div class="min-w-0 flex-1"><p class="text-xs font-semibold text-brand-700">{{ $f->topic }}</p><p class="font-semibold">{{ $f->question }}</p><p class="line-clamp-2 text-sm text-slate-500">{{ $f->answer }}</p></div>
                        <button type="button" class="btn-icon size-8" wire:click="editFaq({{ $f->id }})"><x-icon name="pencil" class="size-4" /></button>
                        <button type="button" class="btn-icon size-8 hover:text-rose-600" wire:click="deleteFaq({{ $f->id }})" wire:confirm="Hapus FAQ ini?"><x-icon name="trash-2" class="size-4" /></button>
                    </li>
                @endforeach
            </ul>
            <form wire:submit="saveFaq" class="space-y-3 border-t border-slate-100 p-5">
                <p class="text-sm font-semibold">{{ $faqId ? 'Ubah FAQ' : 'Tambah FAQ' }}</p>
                <x-input wire:model="faq.topic" placeholder="Topik (mis. Pendaftaran)" list="faq-topics" aria-label="Topik" />
                <datalist id="faq-topics">@foreach ($faqTopics as $topic)<option value="{{ $topic }}">@endforeach</datalist>
                <x-input wire:model="faq.question" placeholder="Pertanyaan" />
                <x-textarea wire:model="faq.answer" rows="3" placeholder="Jawaban" />
                <div class="flex gap-2"><x-button type="submit" size="sm" wire:target="saveFaq">Simpan</x-button>@if ($faqId)<x-button size="sm" variant="ghost" wire:click="$set('faqId', null)">Batal</x-button>@endif</div>
            </form>
        </x-card>

        <x-card title="Testimoni orang tua" :padding="false">
            <ul class="divide-y divide-slate-100">
                @foreach ($testimonials as $t)
                    <li class="flex gap-3 px-5 py-3" wire:key="t-{{ $t->id }}">
                        <div @class(['min-w-0 flex-1', 'opacity-50' => ! $t->is_published])><p class="font-semibold">{{ $t->name }} <span class="font-normal text-slate-500">· {{ $t->relation }}</span></p><p class="line-clamp-2 text-sm text-slate-600">“{{ $t->content }}”</p></div>
                        <button type="button" class="btn-icon size-8" wire:click="toggleTesti({{ $t->id }})"><x-icon :name="$t->is_published ? 'eye-off' : 'eye'" class="size-4" /></button>
                        <button type="button" class="btn-icon size-8" wire:click="editTesti({{ $t->id }})"><x-icon name="pencil" class="size-4" /></button>
                        <button type="button" class="btn-icon size-8 hover:text-rose-600" wire:click="deleteTesti({{ $t->id }})" wire:confirm="Hapus testimoni?"><x-icon name="trash-2" class="size-4" /></button>
                    </li>
                @endforeach
            </ul>
            <form wire:submit="saveTesti" class="space-y-3 border-t border-slate-100 p-5">
                <p class="text-sm font-semibold">{{ $testiId ? 'Ubah testimoni' : 'Tambah testimoni' }}</p>
                <div class="grid gap-3 sm:grid-cols-2"><x-input wire:model="testi.name" placeholder="Nama (mis. Bunda Rina)" /><x-input wire:model="testi.relation" placeholder="Wali dari …" /></div>
                <x-textarea wire:model="testi.content" rows="3" placeholder="Isi testimoni" />
                <div class="flex gap-2"><x-button type="submit" size="sm" wire:target="saveTesti">Simpan</x-button>@if ($testiId)<x-button size="sm" variant="ghost" wire:click="$set('testiId', null)">Batal</x-button>@endif</div>
            </form>
        </x-card>
    </div>
</div>
