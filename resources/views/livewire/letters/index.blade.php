<div>
    <x-page-header title="Surat & dokumen" subtitle="Surat keluar disahkan kepala sekolah sebelum nomor terbit. Surat masuk dicatat, didisposisikan, dan otomatis masuk arsip.">
        @if ($canManage)
            <x-button variant="secondary" icon="inbox" wire:click="createIncoming">Catat surat masuk</x-button>
            <x-button icon="plus" wire:click="create">Buat surat</x-button>
        @endif
    </x-page-header>

    <nav class="mb-6 flex gap-6 overflow-x-auto border-b border-slate-200">
        @php
            $tabs = $isOffice
                ? ['keluar' => 'Surat keluar'.($pendingApproval ? " ($pendingApproval)" : ''), 'masuk' => 'Surat masuk', 'permintaan' => 'Pengajuan wali'.($pendingRequests ? " ($pendingRequests)" : ''), 'disposisi' => 'Disposisi untuk saya']
                : ['disposisi' => 'Disposisi untuk saya'];
        @endphp
        @foreach ($tabs as $key => $label)
            <button type="button" wire:click="$set('tab', '{{ $key }}')" @class(['tab shrink-0', 'active' => $tab === $key])>{{ $label }}</button>
        @endforeach
    </nav>

    <div wire:loading.class="opacity-50" wire:target="tab" class="transition-opacity">
        @if ($tab === 'permintaan')
            <x-card title="Pengajuan surat dari orang tua/wali" subtitle="Buat surat dari pengajuan — data anak terisi otomatis dari templat." :padding="false">
                <ul class="divide-y divide-slate-100">
                    @forelse ($requests as $r)
                        <li class="grid gap-3 px-5 py-4 lg:grid-cols-[1fr_auto]" wire:key="req-{{ $r->id }}">
                            <div>
                                <p class="font-semibold">{{ $r->type_label }} · {{ $r->student->name }}
                                    <x-badge :color="\App\Models\LetterRequest::STATUSES[$r->status][1]">{{ \App\Models\LetterRequest::STATUSES[$r->status][0] }}</x-badge></p>
                                <p class="text-sm text-slate-500">{{ $r->student->classGroup?->name }} · diajukan {{ $r->requester?->name }} · {{ $r->created_at->diffForHumans() }}</p>
                                <p class="mt-1 text-sm">Keperluan: {{ $r->purpose }}</p>
                                @if ($r->response_note)<p class="mt-1 text-sm text-rose-600">Alasan ditolak: {{ $r->response_note }}</p>@endif
                                @if ($r->letter)<p class="mt-1 text-xs text-slate-500">Surat: {{ $r->letter->number ?? 'draf' }} · {{ $r->letter->status_label }}</p>@endif
                            </div>
                            @if ($canManage && in_array($r->status, ['pending', 'processing']) && ! $r->letter)
                                <div class="flex flex-wrap items-start gap-2">
                                    <x-button size="sm" icon="pencil" wire:click="create({{ $r->id }})">Buat surat</x-button>
                                    <div>
                                        <x-input wire:model="rejectNotes.{{ $r->id }}" placeholder="Alasan penolakan" class="w-48" />
                                        @error('rejectNotes.'.$r->id)<p class="form-error">{{ $message }}</p>@enderror
                                    </div>
                                    <x-button size="sm" variant="secondary" wire:click="rejectRequest({{ $r->id }})">Tolak</x-button>
                                </div>
                            @endif
                        </li>
                    @empty
                        <li><x-empty icon="mail-question" title="Belum ada pengajuan" text="Wali dapat mengajukan surat keterangan dari portal orang tua." /></li>
                    @endforelse
                </ul>
            </x-card>
        @else
            <x-card :padding="false">
                <x-slot:actions>
                    <x-search wire:model.live.debounce.400ms="search" placeholder="Perihal / nomor / pihak..." class="w-64" />
                </x-slot:actions>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nomor & perihal</th>
                                <th>{{ $tab === 'keluar' ? 'Tujuan' : 'Pengirim' }}</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($letters as $l)
                                <tr wire:key="l-{{ $l->id }}">
                                    <td>
                                        <p class="font-semibold">{{ $l->subject }}</p>
                                        <p class="font-mono text-xs text-slate-500">{{ $l->number ?? 'Nomor terbit setelah disahkan' }}{{ $l->reference_number ? ' · Ref. '.$l->reference_number : '' }}</p>
                                        <p class="text-xs text-slate-500">{{ $l->type_label }}</p>
                                        @if ($l->status === 'revision' && $l->review_note)<p class="mt-1 text-xs text-rose-600">Catatan revisi: {{ $l->review_note }}</p>@endif
                                        @if ($l->disposition_note)<p class="mt-1 text-xs text-violet-700">Disposisi ke {{ $l->dispositionUser?->name }}: {{ $l->disposition_note }}</p>@endif
                                    </td>
                                    <td class="text-sm">{{ $l->counterpart ?: '-' }}</td>
                                    <td class="whitespace-nowrap text-sm">{{ tanggal($l->letter_date, 'd M Y') }}@if ($l->received_at)<p class="text-xs text-slate-500">diterima {{ tanggal($l->received_at, 'd M') }}</p>@endif</td>
                                    <td><x-badge :color="$l->status_color">{{ $l->status_label }}</x-badge></td>
                                    <td class="text-right whitespace-nowrap">
                                        @if ($l->direction === 'out')
                                            <a href="{{ route('letters.print', $l) }}" target="_blank" class="btn-icon" title="Pratinjau / cetak"><x-icon name="printer" class="size-4" /></a>
                                            @if ($canManage && in_array($l->status, ['draft', 'revision']))
                                                <button type="button" class="btn-icon" wire:click="edit({{ $l->id }})" title="Ubah"><x-icon name="pencil" class="size-4" /></button>
                                                <x-button size="sm" icon="send" wire:click="submit({{ $l->id }})">Ajukan</x-button>
                                                <button type="button" class="btn-icon hover:text-rose-600" wire:click="delete({{ $l->id }})" wire:confirm="Hapus draf surat ini?" title="Hapus"><x-icon name="trash-2" class="size-4" /></button>
                                            @endif
                                            @if ($canApprove && $l->status === 'submitted' && $l->created_by !== auth()->id())
                                                <div class="mt-2 flex items-start justify-end gap-2">
                                                    <div class="text-left">
                                                        <x-input wire:model="reviewNotes.{{ $l->id }}" placeholder="Catatan revisi" class="w-40" />
                                                        @error('reviewNotes.'.$l->id)<p class="form-error">{{ $message }}</p>@enderror
                                                    </div>
                                                    <x-button size="sm" variant="secondary" wire:click="revise({{ $l->id }})">Revisi</x-button>
                                                    <x-button size="sm" icon="stamp" wire:click="approve({{ $l->id }})" wire:confirm="Sahkan surat? Nomor surat terbit dan isi surat terkunci.">Sahkan</x-button>
                                                </div>
                                            @endif
                                        @else
                                            @if ($l->attachment)
                                                <a href="{{ route('files.show', ['type' => 'letter', 'id' => $l->id]) }}" target="_blank" class="btn-icon" title="Lihat pindaian"><x-icon name="eye" class="size-4" /></a>
                                            @endif
                                            @if ($canApprove && $l->status === 'received')
                                                <x-button size="sm" icon="send" wire:click="openDispose({{ $l->id }})">Disposisi</x-button>
                                            @endif
                                            @if ($l->status === 'disposed' && ($l->disposed_to === auth()->id() || $isOffice))
                                                <x-button size="sm" variant="secondary" icon="check" wire:click="markDone({{ $l->id }})">Selesai</x-button>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><x-empty icon="mail" title="Belum ada surat" :text="$tab === 'disposisi' ? 'Disposisi dari kepala sekolah akan tampil di sini.' : null" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="px-5 py-4">{{ $letters->links() }}</div>
            </x-card>
        @endif
    </div>

    {{-- Form surat keluar --}}
    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah surat' : 'Buat surat keluar'" max-width="max-w-3xl">
        <form wire:submit="save" id="letter-form" class="grid gap-4 sm:grid-cols-2">
            <x-select label="Jenis surat" wire:model="form.type" wire:change="applyTemplate" :options="collect(\App\Models\Letter::TYPES)->map(fn ($t) => $t['label'])" />
            <x-input label="Tanggal surat" type="date" wire:model="form.letter_date" />
            @if (\App\Models\Letter::TYPES[$form['type'] ?? 'lainnya']['student'] ?? false)
                <x-select label="Peserta didik" wire:model="form.student_id" wire:change="applyTemplate" :options="$students" placeholder="Pilih anak" required />
                <x-input label="Keperluan" wire:model="form.purpose" wire:change="applyTemplate" placeholder="mis. pengajuan beasiswa" />
            @else
                <x-input label="Keperluan / acara" wire:model="form.purpose" wire:change="applyTemplate" class="sm:col-span-2" hint="Mengisi bagian {keperluan} pada templat" />
            @endif
            <x-input label="Perihal" wire:model="form.subject" required class="sm:col-span-2" />
            <x-input label="Kepada / tujuan" wire:model="form.counterpart" class="sm:col-span-2" placeholder="mis. Yth. Orang tua/wali peserta didik" />
            <x-textarea label="Isi surat" wire:model="form.body" rows="12" class="sm:col-span-2" hint="Diisi otomatis dari templat; silakan sesuaikan. Isi terkunci setelah surat diajukan." />
            <x-file-input label="Lampiran (opsional)" wire:model="attachment" hint="JPG, PNG atau PDF, maks. 4 MB" class="sm:col-span-2" />
        </form>
        <x-slot:footer>
            <x-button variant="secondary" x-on:click="open = false">Batal</x-button>
            <x-button variant="secondary" type="submit" form="letter-form" wire:target="save,attachment">Simpan draf</x-button>
            <x-button icon="send" wire:click="save(true)" wire:target="save,attachment">Simpan & ajukan</x-button>
        </x-slot:footer>
    </x-modal>

    {{-- Form surat masuk --}}
    <x-modal wire:model="showIncoming" title="Catat surat masuk" max-width="max-w-2xl">
        <form wire:submit="saveIncoming" id="incoming-form" class="grid gap-4 sm:grid-cols-2">
            <x-select label="Jenis" wire:model="incoming.type" :options="\App\Models\Letter::INCOMING_TYPES" />
            <x-input label="Nomor surat pengirim" wire:model="incoming.reference_number" />
            <x-input label="Pengirim" wire:model="incoming.counterpart" required class="sm:col-span-2" />
            <x-input label="Perihal" wire:model="incoming.subject" required class="sm:col-span-2" />
            <x-input label="Tanggal surat" type="date" wire:model="incoming.letter_date" />
            <x-input label="Tanggal diterima" type="date" wire:model="incoming.received_at" />
            <x-textarea label="Ringkasan isi" wire:model="incoming.body" rows="3" class="sm:col-span-2" />
            <x-file-input label="Pindaian surat" wire:model="attachment" hint="JPG, PNG atau PDF, maks. 8 MB" class="sm:col-span-2" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="incoming-form" wire:target="saveIncoming,attachment">Simpan & arsipkan</x-button></x-slot:footer>
    </x-modal>

    {{-- Disposisi --}}
    <x-modal wire:model="showDispose" title="Disposisi surat masuk">
        <form wire:submit="saveDispose" id="dispose-form" class="grid gap-4">
            <x-select label="Diteruskan kepada" wire:model="dispose.user_id" :options="$staff" placeholder="Pilih pegawai" />
            <x-textarea label="Instruksi" wire:model="dispose.note" rows="3" placeholder="mis. Mohon ditindaklanjuti dan hadir mewakili sekolah" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="dispose-form" icon="send" wire:target="saveDispose">Kirim disposisi</x-button></x-slot:footer>
    </x-modal>
</div>
