{{-- Isi percakapan + form kirim. Variabel: $messages, $participants --}}
<div class="flex h-[60vh] min-h-96 flex-col">
    <div class="flex-1 space-y-3 overflow-y-auto px-5 py-4" wire:poll.15s
         x-data x-init="$el.scrollTop = $el.scrollHeight" x-effect="$el.scrollTop = $el.scrollHeight">
        @forelse ($messages as $m)
            @php $mine = $m->sender_id === auth()->id(); @endphp
            <div @class(['flex', 'justify-end' => $mine]) wire:key="m-{{ $m->id }}">
                <div @class(['max-w-[80%] rounded-2xl px-4 py-2.5 text-sm', 'rounded-br-md bg-brand-700 text-white' => $mine, 'rounded-bl-md bg-slate-100 text-tinta' => ! $mine])>
                    @unless ($mine)<p class="mb-0.5 text-xs font-semibold text-brand-700">{{ $m->sender?->name }} · {{ $m->sender?->isParent() ? 'Wali' : 'Guru' }}</p>@endunless
                    <p class="whitespace-pre-line">{{ $m->body }}</p>
                    @if ($m->attachment)
                        <a href="{{ route('files.show', ['type' => 'message', 'id' => $m->id]) }}" target="_blank" @class(['mt-1 inline-flex items-center gap-1 text-xs underline', 'text-white/90' => $mine, 'text-brand-700' => ! $mine])><x-icon name="paperclip" class="size-3" /> Lampiran</a>
                    @endif
                    <p @class(['mt-1 text-[10px]', 'text-white/70' => $mine, 'text-slate-400' => ! $mine])>{{ $m->created_at->translatedFormat('d M, H:i') }}</p>
                </div>
            </div>
        @empty
            <x-empty icon="message-circle" title="Belum ada pesan" text="Mulai percakapan. Pesan hanya dapat dibaca oleh guru kelompok dan orang tua/wali anak ini." />
        @endforelse
    </div>
    <form wire:submit="send" class="border-t border-slate-100 p-4">
        <div class="flex items-end gap-2">
            <label class="btn-icon cursor-pointer" title="Lampirkan foto/PDF">
                <x-icon name="paperclip" class="size-5" />
                <input type="file" wire:model="attachment" accept="image/*,application/pdf" class="sr-only">
            </label>
            <textarea wire:model="body" rows="2" class="form-control flex-1" placeholder="Tulis pesan…" x-on:keydown.ctrl.enter="$wire.send()"></textarea>
            <x-button type="submit" icon="send" wire:target="send,attachment">Kirim</x-button>
        </div>
        @if ($attachment)<p class="mt-1 text-xs text-slate-500">Lampiran: {{ $attachment->getClientOriginalName() }}</p>@endif
        @error('body')<p class="form-error">{{ $message }}</p>@enderror
        @error('attachment')<p class="form-error">{{ $message }}</p>@enderror
        <p class="mt-1 text-xs text-slate-400">Peserta: {{ $participants->pluck('name')->implode(', ') }}</p>
    </form>
</div>
