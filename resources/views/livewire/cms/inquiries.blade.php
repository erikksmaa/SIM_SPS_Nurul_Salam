<div>
    <x-page-header title="Pesan masuk" subtitle="Balas melalui WhatsApp, lalu catat ringkasan balasan di sini." />
    <div class="mx-auto max-w-3xl space-y-3">
        <x-card :padding="false">
            <x-table.toolbar :table="$table" sort-menu :bordered="false" />
        </x-card>
        @forelse ($inquiries as $q)
            @php $wa = preg_replace('/^0/', '62', preg_replace('/\D/', '', (string) $q->phone)); @endphp
            <div class="card p-5" wire:key="q-{{ $q->id }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div><p class="font-semibold">{{ $q->name }} <span class="font-normal text-slate-500">· {{ $q->subject }}</span></p><p class="text-xs text-slate-500">{{ $q->phone }} {{ $q->email ? '· '.$q->email : '' }} · {{ $q->created_at->diffForHumans() }}</p></div>
                    <x-badge :color="$q->status === 'dibalas' ? 'emerald' : 'amber'">{{ ucfirst($q->status) }}</x-badge>
                </div>
                <p class="mt-3 leading-relaxed whitespace-pre-line">{{ $q->message }}</p>
                @if ($q->status === 'dibalas')
                    @if ($q->reply)<p class="mt-3 rounded-xl bg-brand-50 p-3 text-sm"><span class="font-semibold">Balasan:</span> {{ $q->reply }}</p>@endif
                @else
                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($q->phone)<a href="https://wa.me/{{ $wa }}?text={{ urlencode('Assalamu\'alaikum '.$q->name.', terima kasih telah menghubungi '.setting('school_name').'. ') }}" target="_blank" class="btn btn-secondary btn-sm"><x-icon name="message-circle" class="size-4" /> Balas via WhatsApp</a>@endif
                        <input wire:model="replies.{{ $q->id }}" placeholder="Ringkasan balasan (opsional)" class="form-control min-w-48 flex-1 py-1.5">
                        <x-button size="sm" wire:click="markReplied({{ $q->id }})">Tandai dibalas</x-button>
                    </div>
                @endif
            </div>
        @empty
            <x-card><x-table.empty :table="$table" :row="false" icon="inbox" title="Belum ada pesan" /></x-card>
        @endforelse
        @if ($inquiries->total())<x-card :padding="false"><x-table.footer :rows="$inquiries" :bordered="false" /></x-card>@endif
    </div>
</div>
