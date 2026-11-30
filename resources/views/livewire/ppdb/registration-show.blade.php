<div>
    @php $reg = $registration; $user = auth()->user(); @endphp
    <x-page-header :title="$reg->child_name" :subtitle="$reg->registration_number.' · '.$reg->period->name" :back="route('ppdb.registrations')">
        <x-badge :color="$reg->status_color" class="px-3 py-1 text-sm">{{ $reg->status_label }}</x-badge>
    </x-page-header>

    @if ($account)
        <x-alert type="success" icon="user-check" class="mb-6">
            <p class="font-semibold">Peserta didik aktif dan akun wali siap dipakai.</p>
            <p class="mt-1">Email login: <strong>{{ $account['email'] }}</strong>
                @if ($account['password']) · Kata sandi awal: <strong class="font-mono">{{ $account['password'] }}</strong> (sampaikan ke wali, hanya tampil sekali)
                @else · Akun wali sudah ada sebelumnya (saudara kandung), anak baru otomatis terhubung. @endif
            </p>
            <a href="{{ route('students.show', $account['student_id']) }}" wire:navigate class="mt-2 inline-block font-semibold underline">Buka data peserta didik</a>
        </x-alert>
    @endif

    <div class="grid gap-6 xl:grid-cols-[1fr_380px]">
        <div class="space-y-6">
            <x-card title="Data anak">
                <dl class="grid gap-5 sm:grid-cols-3">
                    <x-info label="Nama lengkap">{{ $reg->child_name }}</x-info>
                    <x-info label="Panggilan">{{ $reg->child_nickname }}</x-info>
                    <x-info label="Jenis kelamin">{{ $reg->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</x-info>
                    <x-info label="Tempat, tanggal lahir">{{ $reg->birth_place }}, {{ tanggal($reg->birth_date) }}</x-info>
                    <x-info label="Usia saat ini">{{ umur($reg->birth_date) }}</x-info>
                    <x-info label="Agama">{{ $reg->religion }}</x-info>
                    <x-info label="NIK">{{ $reg->nik }}</x-info>
                    <x-info label="Anak ke-">{{ $reg->child_order }}</x-info>
                    <x-info label="Kelompok diminati">{{ $reg->preferred_group }}</x-info>
                    <x-info label="Alamat" class="sm:col-span-3">{{ $reg->address }}</x-info>
                    <x-info label="Catatan kesehatan" class="sm:col-span-3">{{ $reg->health_notes }}</x-info>
                </dl>
            </x-card>

            <x-card title="Orang tua & kontak">
                <dl class="grid gap-5 sm:grid-cols-3">
                    <x-info label="Ayah">{{ $reg->father_name }}</x-info>
                    <x-info label="No. HP ayah">{{ $reg->father_phone }}</x-info>
                    <x-info label="Pekerjaan ayah">{{ $reg->father_occupation }}</x-info>
                    <x-info label="Ibu">{{ $reg->mother_name }}</x-info>
                    <x-info label="No. HP ibu">{{ $reg->mother_phone }}</x-info>
                    <x-info label="Pekerjaan ibu">{{ $reg->mother_occupation }}</x-info>
                    <x-info label="Email">{{ $reg->contact_email }}</x-info>
                    <x-info label="WhatsApp">
                        <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/\D/', '', $reg->contact_phone)) }}" target="_blank" class="text-brand-700 underline">{{ $reg->contact_phone }}</a>
                    </x-info>
                </dl>
            </x-card>

            <x-card title="Dokumen persyaratan" :padding="false">
                <ul class="divide-y divide-slate-100">
                    @forelse ($reg->documents as $doc)
                        <li class="flex flex-wrap items-center gap-3 px-5 py-3.5">
                            <span class="flex size-10 items-center justify-center rounded-xl bg-slate-50 text-slate-500"><x-icon name="file" class="size-5" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold">{{ $doc->type_label }}</span>
                                <a href="{{ $doc->url }}" target="_blank" class="block truncate text-xs text-brand-700 hover:underline">{{ $doc->original_name }}</a>
                            </span>
                            @if ($doc->status === 'valid')<x-badge color="emerald">Valid</x-badge>@elseif ($doc->status === 'invalid')<x-badge color="rose">Tidak valid</x-badge>@endif
                            @can('kelola-ppdb')
                                <button type="button" class="btn-icon hover:text-emerald-600" wire:click="setDocumentStatus({{ $doc->id }}, 'valid')" title="Tandai valid"><x-icon name="check" class="size-4" /></button>
                                <button type="button" class="btn-icon hover:text-rose-600" wire:click="setDocumentStatus({{ $doc->id }}, 'invalid')" title="Tandai tidak valid"><x-icon name="x" class="size-4" /></button>
                            @endcan
                        </li>
                    @empty
                        <li class="px-5 py-6 text-sm text-slate-500">Belum ada dokumen diunggah.</li>
                    @endforelse
                </ul>
            </x-card>

            @if ($reg->invoices->isNotEmpty())
                <x-card title="Tagihan terkait" :padding="false">
                    <table class="table">
                        <tbody>
                            @foreach ($reg->invoices as $invoice)
                                <tr>
                                    <td><p class="font-semibold">{{ $invoice->title }}</p><p class="text-xs text-slate-500">{{ $invoice->number }}</p></td>
                                    <td>{{ rupiah($invoice->total) }}</td>
                                    <td class="text-right"><x-badge :color="$invoice->status_color">{{ $invoice->status_label }}</x-badge></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-card>
            @endif
        </div>

        {{-- Panel aksi sesuai alur --}}
        <aside class="space-y-6">
            @can('kelola-ppdb')
                @if (in_array($reg->status, ['submitted', 'revision']))
                    <x-card title="Verifikasi TU" subtitle="Periksa data & dokumen lalu teruskan ke kepala sekolah">
                        <div class="space-y-4">
                            <x-input label="Jadwal observasi / wawancara (opsional)" type="datetime-local" wire:model="interviewAt" />
                            <x-button icon="badge-check" wire:click="verify" class="w-full">Verifikasi & teruskan</x-button>
                            <div class="border-t border-slate-100 pt-4">
                                <x-textarea label="Minta perbaikan" wire:model="revisionNote" rows="2" placeholder="Contoh: foto akta buram, mohon unggah ulang" />
                                <x-button variant="secondary" icon="undo-2" wire:click="requestRevision" class="mt-3 w-full">Kirim permintaan perbaikan</x-button>
                            </div>
                        </div>
                    </x-card>
                @endif

                @if (in_array($reg->status, ['accepted', 'reenrolled']))
                    <x-card title="Aktivasi peserta didik" subtitle="Data anak, keluarga, dan akun wali dibuat otomatis">
                        @if ($reg->status === 'accepted')
                            <x-alert type="warning" class="mb-4">Menunggu daftar ulang. Status berubah otomatis setelah bendahara memverifikasi pembayaran.</x-alert>
                            <x-button variant="secondary" size="sm" wire:click="markReenrolled" wire:confirm="Tandai sudah daftar ulang tanpa tagihan?" class="mb-4">Tandai daftar ulang manual</x-button>
                        @endif
                        <x-select label="Tempatkan di kelompok" wire:model="classGroupId" placeholder="Pilih kelompok">
                            @foreach ($groups as $group)
                                <option value="{{ $group->id }}">{{ $group->name }} ({{ $group->students_count }}/{{ $group->capacity }})</option>
                            @endforeach
                        </x-select>
                        <x-button icon="user-check" wire:click="convert" wire:confirm="Aktifkan {{ $reg->child_name }} sebagai peserta didik?" class="mt-4 w-full">Aktifkan peserta didik</x-button>
                    </x-card>
                @endif
            @endcan

            @can('putuskan-ppdb')
                @if (in_array($reg->status, ['verified', 'interview', 'waitlisted']))
                    <x-card title="Keputusan kepala sekolah" :subtitle="'Sisa kuota: '.$reg->period->remaining_quota.' dari '.$reg->period->quota">
                        <x-textarea label="Catatan keputusan" wire:model="decisionNote" rows="2" />
                        <div class="mt-4 grid gap-2">
                            <x-button icon="circle-check" wire:click="decide('accepted')" wire:confirm="Terima {{ $reg->child_name }}? Tagihan daftar ulang akan terbit otomatis.">Terima</x-button>
                            <div class="grid grid-cols-2 gap-2">
                                <x-button variant="secondary" wire:click="decide('waitlisted')">Daftar tunggu</x-button>
                                <x-button variant="danger" wire:click="decide('rejected')" wire:confirm="Tolak pendaftaran ini?">Tolak</x-button>
                            </div>
                        </div>
                    </x-card>
                @endif
            @endcan

            <x-card title="Riwayat proses">
                <ol class="space-y-4 text-sm">
                    <li class="flex gap-3"><x-icon name="send" class="size-4 text-brand-500" /><span>Dikirim {{ tanggal($reg->created_at, 'd M Y H.i') }}</span></li>
                    @if ($reg->revision_note && $reg->status === 'revision')
                        <li class="flex gap-3"><x-icon name="undo-2" class="size-4 text-orange-500" /><span>Perbaikan diminta: {{ $reg->revision_note }}</span></li>
                    @endif
                    @if ($reg->verified_at)
                        <li class="flex gap-3"><x-icon name="badge-check" class="size-4 text-sky-500" /><span>Diverifikasi {{ $reg->verifier?->name }} · {{ tanggal($reg->verified_at, 'd M Y H.i') }}</span></li>
                    @endif
                    @if ($reg->interview_at)
                        <li class="flex gap-3"><x-icon name="calendar-clock" class="size-4 text-violet-500" /><span>Observasi {{ tanggal($reg->interview_at, 'd M Y H.i') }}</span></li>
                    @endif
                    @if ($reg->decided_at)
                        <li class="flex gap-3"><x-icon name="stamp" class="size-4 text-emerald-500" /><span>{{ $reg->status_label }} oleh {{ $reg->decider?->name }} · {{ tanggal($reg->decided_at, 'd M Y') }}@if ($reg->decision_note) — {{ $reg->decision_note }}@endif</span></li>
                    @endif
                </ol>
            </x-card>
        </aside>
    </div>
</div>
