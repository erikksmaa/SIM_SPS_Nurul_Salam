<div>
    <x-site.page-hero title="Cek tiket pengaduan" lead="Masukkan kode tiket dan 4 digit akhir nomor HP yang Anda pakai saat mengirim." :breadcrumbs="['Kontak' => route('contact'), 'Saran & pengaduan' => route('site.feedback')]" current="Cek tiket">
        <x-site.tabs-pill fade="from-kertas" label="Saran & pengaduan" :items="[
            ['label' => 'Kirim saran / pengaduan', 'href' => route('site.feedback'), 'active' => false],
            ['label' => 'Cek tiket', 'href' => route('site.feedback.check'), 'active' => true],
        ]" />
    </x-site.page-hero>

    <section class="py-8 sm:py-12 lg:py-14">
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            @if (! $ticket)
                <x-site.card :hover="false" class="p-6 sm:p-9">
                    <form wire:submit="check" class="grid gap-5 sm:grid-cols-[1fr_12rem_auto] sm:items-end">
                        <x-input label="Kode tiket" wire:model="code" placeholder="SP-XXXXXX" class="uppercase" autocomplete="off" />
                        <x-input label="4 digit akhir HP" wire:model="last4" inputmode="numeric" maxlength="4" placeholder="1234" autocomplete="off" />
                        <button type="submit" class="btn-dark-pill h-11" wire:target="check" wire:loading.attr="disabled"><x-icon name="search" class="size-4" /> Cek</button>
                    </form>
                </x-site.card>
                <p class="mt-6 text-center text-slate-600">Belum punya tiket? <a href="{{ route('site.feedback') }}" class="font-semibold text-brand-700 underline underline-offset-4">Kirim saran atau pengaduan</a>.</p>
            @else
                @php
                    $steps = array_keys(\App\Models\FeedbackTicket::STATUSES);
                    $position = array_search($ticket->status, $steps, true);
                    [$categoryLabel, $categoryIcon, $categoryColor] = \App\Models\FeedbackTicket::CATEGORIES[$ticket->category] ?? [$ticket->category, 'messages-square', 'coklat'];
                @endphp
                <x-site.card :hover="false" class="overflow-hidden">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-krem-tua bg-krem p-6 sm:p-8">
                        <div>
                            <p class="font-display text-2xl font-bold tracking-wider text-tinta">{{ $ticket->code }}</p>
                            <p class="mt-1 text-sm text-slate-500">Dikirim {{ tanggal($ticket->created_at, 'd F Y, H.i') }}</p>
                        </div>
                        <x-site.badge :color="$categoryColor"><x-icon :name="$categoryIcon" class="size-3.5" /> {{ $categoryLabel }}</x-site.badge>
                    </div>

                    <div class="p-6 sm:p-8">
                        <ol class="grid grid-cols-3 gap-2" aria-label="Status tiket">
                            @foreach (\App\Models\FeedbackTicket::STATUSES as $key => [$label])
                                @php $done = $loop->index <= $position; @endphp
                                <li class="text-center">
                                    <span @class(['mx-auto flex size-10 items-center justify-center rounded-full font-display font-bold', 'bg-brand-800 text-white' => $done, 'bg-krem text-slate-400 ring-1 ring-krem-tua' => ! $done])>
                                        @if ($done)<x-icon name="check" class="size-5" />@else{{ $loop->iteration }}@endif
                                    </span>
                                    <span @class(['mt-2 block text-sm', 'font-semibold text-tinta' => $done, 'text-slate-500' => ! $done]) @if ($key === $ticket->status) aria-current="step" @endif>{{ $label }}</span>
                                </li>
                            @endforeach
                        </ol>

                        <h2 class="mt-8 text-sm font-bold text-slate-500">Pesan Anda</h2>
                        <p class="mt-2 leading-relaxed whitespace-pre-line text-slate-700">{{ $ticket->message }}</p>

                        <h2 class="mt-8 text-sm font-bold text-slate-500">Tanggapan sekolah</h2>
                        @if ($ticket->response)
                            <div class="mt-2 rounded-2xl border border-mentari/50 bg-mentari-soft/50 p-5">
                                <p class="leading-relaxed whitespace-pre-line text-tinta">{{ $ticket->response }}</p>
                                <p class="mt-3 text-sm text-slate-500">{{ tanggal($ticket->responded_at, 'd F Y') }}</p>
                            </div>
                        @else
                            <p class="mt-2 rounded-2xl bg-krem p-5 text-slate-600">Belum ada tanggapan. Kiriman Anda sudah kami terima dan akan ditindaklanjuti.</p>
                        @endif

                        <button type="button" wire:click="again" class="btn-outline-pill mt-8">Cek tiket lain</button>
                    </div>
                </x-site.card>
            @endif
        </div>
    </section>
</div>
