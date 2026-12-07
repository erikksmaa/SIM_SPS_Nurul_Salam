<div>
    <x-site.page-hero title="Cek status pendaftaran" lead="Masukkan nomor pendaftaran dan kode akses yang Anda terima setelah mengirim formulir." />
    <div class="bg-white py-8 sm:py-12 lg:py-14">
    <div class="mx-auto max-w-2xl px-4 sm:px-6">

        @if (! $registration)
            <form wire:submit="check" class="mt-6 grid gap-5 rounded-3xl bg-krim p-7 border border-krim sm:grid-cols-2">
                <x-input label="Nomor pendaftaran" wire:model="number" placeholder="PPDB-2026-0001" />
                <x-input label="Kode akses" wire:model="code" placeholder="6 karakter" class="uppercase" />
                <div class="sm:col-span-2"><x-button type="submit" icon="search" wire:target="check" class="rounded-full px-6">Lihat status</x-button></div>
            </form>
        @else
            @php
                $flow = ['submitted' => 'Dikirim', 'verified' => 'Diverifikasi TU', 'accepted' => 'Diterima', 'reenrolled' => 'Daftar ulang', 'converted' => 'Peserta didik aktif'];
                $order = array_keys($flow);
                $position = match ($registration->status) {
                    'revision' => 0, 'interview' => 1, 'waitlisted', 'rejected' => 1,
                    default => array_search($registration->status, $order),
                };
            @endphp
            <div class="mt-6 rounded-3xl bg-krim p-7 border border-krim">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-sm text-slate-500">{{ $registration->registration_number }}</p>
                        <p class="font-display text-2xl font-semibold">{{ $registration->child_name }}</p>
                        <p class="text-sm text-slate-500">{{ $registration->period->name }}</p>
                    </div>
                    <x-badge :color="$registration->status_color" class="text-sm">{{ $registration->status_label }}</x-badge>
                </div>

                <ol class="mt-8 space-y-4">
                    @foreach ($flow as $key => $label)
                        @php $done = $loop->index <= $position && ! in_array($registration->status, ['rejected']); @endphp
                        <li class="flex items-center gap-3">
                            <span @class(['flex size-7 items-center justify-center rounded-full text-xs font-bold', 'bg-brand-600 text-white' => $done, 'bg-slate-100 text-slate-400' => ! $done])>
                                @if ($done)<x-icon name="check" class="size-4" />@else{{ $loop->iteration }}@endif
                            </span>
                            <span @class(['font-semibold', 'text-tinta' => $done, 'text-slate-400' => ! $done])>{{ $label }}</span>
                        </li>
                    @endforeach
                </ol>

                @if ($registration->status === 'interview' && $registration->interview_at)
                    <x-alert type="info" icon="calendar-clock" class="mt-6">Jadwal observasi/wawancara: <strong>{{ tanggal($registration->interview_at, 'l, d F Y H.i') }} WIB</strong> di sekolah. Mohon hadir bersama Ananda.</x-alert>
                @endif
                @if ($registration->status === 'waitlisted')
                    <x-alert type="warning" class="mt-6">Ananda masuk daftar tunggu. Kami akan menghubungi Anda bila kuota tersedia.</x-alert>
                @endif
                @if ($registration->status === 'rejected')
                    <x-alert type="danger" class="mt-6">Mohon maaf, pendaftaran belum dapat diterima. {{ $registration->decision_note }}</x-alert>
                @endif
                @if ($registration->status === 'converted')
                    <x-alert type="success" class="mt-6">Selamat! Ananda resmi menjadi peserta didik. Silakan masuk ke Portal Orang Tua menggunakan email {{ $registration->contact_email }}.</x-alert>
                @endif

                @if ($registration->invoices->isNotEmpty())
                    <h2 class="mt-8 font-display text-lg font-semibold">Tagihan</h2>
                    <ul class="mt-3 divide-y divide-slate-100 rounded-2xl border border-krem-tua">
                        @foreach ($registration->invoices as $invoice)
                            <li class="flex items-center justify-between gap-3 p-4">
                                <span><span class="block font-semibold">{{ $invoice->title }}</span><span class="text-sm text-slate-500">{{ $invoice->number }}</span></span>
                                <span class="text-right"><span class="block font-semibold">{{ rupiah($invoice->total) }}</span><x-badge :color="$invoice->status_color">{{ $invoice->status_label }}</x-badge></span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-3 text-sm text-slate-500">Pembayaran: tunai di sekolah atau transfer ke {{ setting('bank_name') }} {{ setting('bank_account') }} a.n. {{ setting('bank_holder') }}, lalu konfirmasi ke TU.</p>
                @endif

                @if ($registration->status === 'revision')
                    <form wire:submit="resubmit" class="mt-8 rounded-2xl bg-orange-50 p-5">
                        <p class="font-semibold text-orange-900">Perlu perbaikan dokumen</p>
                        <p class="mt-1 text-sm text-orange-800">{{ $registration->revision_note }}</p>
                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            @foreach (\App\Models\PpdbRegistration::DOCUMENT_TYPES as $type => $label)
                                <x-file-input :label="$label" wire:model="uploads.{{ $type }}" />
                            @endforeach
                        </div>
                        <x-button type="submit" icon="upload" wire:target="resubmit" class="mt-5 rounded-full">Kirim perbaikan</x-button>
                    </form>
                @endif
            </div>
            <button type="button" wire:click="resetCheck" class="mt-4 text-sm font-semibold text-brand-700">Cek pendaftaran lain</button>
        @endif
    </div>
    </div>
</div>
