<div>
    <x-page-header :title="'Surat untuk '.($child->nickname ?: $child->name)" subtitle="Ajukan surat keterangan aktif, pindah, atau rekomendasi. Surat yang sudah disahkan dapat langsung diunduh.">
        <x-button icon="plus" wire:click="create">Ajukan surat</x-button>
    </x-page-header>

    <div class="grid gap-6 xl:grid-cols-2">
        <x-card title="Surat yang sudah terbit" :padding="false">
            <ul class="divide-y divide-slate-100">
                @forelse ($issued as $l)
                    <li class="flex items-center justify-between gap-3 px-5 py-3">
                        <span class="min-w-0">
                            <span class="block font-semibold">{{ $l->type_label }}</span>
                            <span class="block font-mono text-xs text-slate-500">{{ $l->number }} · {{ tanggal($l->letter_date, 'd M Y') }}</span>
                        </span>
                        <x-button size="sm" variant="secondary" icon="download" href="{{ route('letters.print', $l) }}" target="_blank">Unduh</x-button>
                    </li>
                @empty
                    <li><x-empty icon="mail-check" title="Belum ada surat" text="Surat yang disahkan kepala sekolah akan tampil di sini." /></li>
                @endforelse
            </ul>
        </x-card>

        <x-card title="Riwayat pengajuan" :padding="false">
            <ul class="divide-y divide-slate-100">
                @forelse ($requests as $r)
                    <li class="flex items-start justify-between gap-3 px-5 py-3 text-sm">
                        <span class="min-w-0">
                            <span class="block font-semibold">{{ $r->type_label }}</span>
                            <span class="block text-slate-500">{{ $r->purpose }} · {{ $r->created_at->translatedFormat('d M Y') }}</span>
                            @if ($r->response_note)<span class="block text-rose-600">{{ $r->response_note }}</span>@endif
                        </span>
                        <x-badge :color="\App\Models\LetterRequest::STATUSES[$r->status][1]">{{ \App\Models\LetterRequest::STATUSES[$r->status][0] }}</x-badge>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-slate-500">Belum ada pengajuan.</li>
                @endforelse
            </ul>
        </x-card>
    </div>

    <x-modal wire:model="showForm" title="Ajukan surat">
        <form wire:submit="save" id="pletter-form" class="grid gap-4">
            <x-select label="Jenis surat" wire:model="form.type" :options="collect(\App\Models\Letter::REQUESTABLE)->mapWithKeys(fn ($t) => [$t => \App\Models\Letter::TYPES[$t]['label']])" />
            <x-input label="Keperluan" wire:model="form.purpose" placeholder="mis. pendaftaran BPJS, pindah domisili" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="pletter-form" icon="send" wire:target="save">Kirim pengajuan</x-button></x-slot:footer>
    </x-modal>
</div>
