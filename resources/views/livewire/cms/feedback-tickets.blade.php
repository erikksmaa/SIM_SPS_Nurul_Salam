<div>
    <x-page-header title="Saran & pengaduan" subtitle="Kiriman dari website. Tanggapan yang disimpan terlihat oleh pengirim lewat halaman cek tiket.">
        <x-button variant="secondary" icon="external-link" :href="route('site.feedback')" target="_blank">Lihat formulir</x-button>
    </x-page-header>

    <div class="mx-auto max-w-3xl space-y-3">
        <x-card :padding="false">
            <x-table.toolbar :table="$table" sort-menu :bordered="false" />
        </x-card>

        @forelse ($tickets as $ticket)
            <div class="card p-5" wire:key="t-{{ $ticket->id }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold">
                            <span class="font-mono tracking-wide">{{ $ticket->code }}</span>
                            <span class="font-normal text-slate-500">· {{ $ticket->category_label }} · {{ $ticket->sender_name }}</span>
                        </p>
                        <p class="text-xs text-slate-500">
                            @if ($ticket->is_anonymous)
                                HP ••••{{ $ticket->phone_last4 }}
                            @else
                                {{ $ticket->phone }}{{ $ticket->email ? ' · '.$ticket->email : '' }}
                            @endif
                            · {{ $ticket->created_at->diffForHumans() }}
                        </p>
                    </div>
                    <x-badge :color="\App\Models\FeedbackTicket::STATUSES[$ticket->status][1] ?? 'slate'">{{ $ticket->status_label }}</x-badge>
                </div>

                <p class="mt-3 leading-relaxed whitespace-pre-line">{{ $ticket->message }}</p>
                @if ($ticket->attachment)
                    <a href="{{ route('files.show', ['feedback', $ticket->id]) }}" target="_blank" class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline"><x-icon name="paperclip" class="size-4" /> Lihat lampiran</a>
                @endif

                @if ($canManage)
                    <form wire:submit="respond({{ $ticket->id }})" class="mt-4 space-y-2 border-t border-slate-100 pt-4">
                        <textarea wire:model="drafts.{{ $ticket->id }}.response" rows="2" class="form-control" placeholder="Tulis tanggapan untuk pengirim (tampil di halaman cek tiket)" aria-label="Tanggapan tiket {{ $ticket->code }}"></textarea>
                        <div class="flex flex-wrap items-center gap-2">
                            <select wire:model="drafts.{{ $ticket->id }}.status" class="form-control w-auto py-1.5" aria-label="Status tiket {{ $ticket->code }}">
                                @foreach (\App\Models\FeedbackTicket::STATUSES as $key => [$label])
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-button type="submit" size="sm" wire:target="respond({{ $ticket->id }})">Simpan tanggapan</x-button>
                            @if ($ticket->responded_at)<span class="text-xs text-slate-500">Ditanggapi {{ $ticket->responder?->name ? 'oleh '.$ticket->responder->name.' ' : '' }}{{ $ticket->responded_at->diffForHumans() }}</span>@endif
                        </div>
                        @error("drafts.{$ticket->id}.response")<p class="form-error">{{ $message }}</p>@enderror
                    </form>
                @elseif ($ticket->response)
                    <p class="mt-3 rounded-xl bg-brand-50 p-3 text-sm"><span class="font-semibold">Tanggapan:</span> {{ $ticket->response }}</p>
                @endif
            </div>
        @empty
            <x-card><x-table.empty :table="$table" :row="false" icon="messages-square" title="Belum ada saran atau pengaduan" /></x-card>
        @endforelse

        @if ($tickets->total())<x-card :padding="false"><x-table.footer :rows="$tickets" :bordered="false" /></x-card>@endif
    </div>
</div>
