<div>
    <x-page-header title="Perencanaan pembelajaran" subtitle="Susun RPPM mingguan dan RPPH harian berdasarkan tema dan indikator perkembangan. Kepala sekolah meninjau sebelum dipakai.">
        @if ($canWrite)
            @if ($templates->isNotEmpty())
                <div x-data="{ open: false }" class="relative">
                    <x-button variant="secondary" icon="file-check" x-on:click="open = !open">Dari templat</x-button>
                    <div x-show="open" x-cloak x-on:click.outside="open = false" class="absolute right-0 z-20 mt-2 max-h-72 w-72 overflow-y-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
                        @foreach ($templates as $t)
                            <button type="button" class="block w-full rounded-xl px-3 py-2 text-left text-sm hover:bg-brand-50" wire:click="create('{{ $t->type }}', null, {{ $t->id }})" x-on:click="open = false">
                                <span class="font-semibold">{{ $t->theme }}</span>
                                <span class="block text-xs text-slate-500">{{ strtoupper($t->type) }}{{ $t->sub_theme ? ' · '.$t->sub_theme : '' }}{{ $t->is_template ? ' · templat' : '' }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
            <x-button variant="secondary" icon="plus" wire:click="create('rpph')">RPPH</x-button>
            <x-button icon="plus" wire:click="create('rppm')">RPPM</x-button>
        @endif
    </x-page-header>

    <x-card :padding="false">
        <x-slot:actions>
            <x-select wire:model.live="group" :options="$groups" placeholder="Semua kelompok" class="w-44" />
            <x-select wire:model.live="type" :options="['rppm' => 'RPPM', 'rpph' => 'RPPH']" placeholder="Semua jenis" class="w-36" />
            <x-select wire:model.live="status" :options="collect(\App\Models\LessonPlan::STATUSES)->map(fn ($s) => $s[0])" placeholder="Semua status" class="w-44" />
        </x-slot:actions>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Tema</th><th>Jenis</th><th>Kelompok</th><th>Periode</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($plans as $p)
                        <tr wire:key="lp-{{ $p->id }}">
                            <td>
                                <button type="button" class="text-left" wire:click="show({{ $p->id }})">
                                    <span class="block font-semibold hover:text-brand-700">{{ $p->theme }}</span>
                                    <span class="block text-xs text-slate-500">{{ $p->sub_theme }}{{ $p->parent ? ' · bagian dari RPPM '.$p->parent->theme : '' }}</span>
                                </button>
                            </td>
                            <td><x-badge :color="$p->type === 'rppm' ? 'violet' : 'sky'">{{ strtoupper($p->type) }}</x-badge>@if ($p->type === 'rppm' && $p->daily_plans_count)<span class="ml-1 text-xs text-slate-500">{{ $p->daily_plans_count }} RPPH</span>@endif</td>
                            <td class="text-sm">{{ $p->classGroup?->name }}</td>
                            <td class="whitespace-nowrap text-sm">{{ tanggal($p->start_date, 'd M') }}{{ $p->end_date->ne($p->start_date) ? ' – '.tanggal($p->end_date, 'd M Y') : ' '.$p->start_date->year }}</td>
                            <td><x-badge :color="$p->status_color">{{ $p->status_label }}</x-badge>@if ($p->is_template)<x-badge color="brand" class="ml-1">templat</x-badge>@endif</td>
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ route('learning.plans.print', $p) }}" target="_blank" class="btn-icon" title="Cetak"><x-icon name="printer" class="size-4" /></a>
                                @if ($canWrite && $p->isEditable())
                                    <button type="button" class="btn-icon" wire:click="edit({{ $p->id }})" title="Ubah"><x-icon name="pencil" class="size-4" /></button>
                                    <x-button size="sm" icon="send" wire:click="submit({{ $p->id }})">Ajukan</x-button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty icon="pencil-ruler" title="Belum ada rencana pembelajaran" text="Mulai dari RPPM mingguan, lalu turunkan menjadi RPPH harian." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4">{{ $plans->links() }}</div>
    </x-card>

    {{-- Detail & tinjauan --}}
    <x-modal wire:model="showDetail" :title="$detail ? strtoupper($detail->type).' — '.$detail->theme : 'Detail'" max-width="max-w-3xl">
        @if ($detail)
            <div class="space-y-5 text-sm">
                <dl class="grid gap-4 sm:grid-cols-4">
                    <x-info label="Kelompok">{{ $detail->classGroup?->name }}</x-info>
                    <x-info label="Periode">{{ tanggal($detail->start_date, 'd M') }} – {{ tanggal($detail->end_date, 'd M Y') }}</x-info>
                    <x-info label="Subtema">{{ $detail->sub_theme }}</x-info>
                    <x-info label="Status"><x-badge :color="$detail->status_color">{{ $detail->status_label }}</x-badge></x-info>
                </dl>
                @if ($detail->review_note)
                    <x-alert :type="$detail->status === 'revision' ? 'warning' : 'info'">Catatan kepala sekolah: {{ $detail->review_note }}</x-alert>
                @endif
                @foreach (['objectives' => 'Tujuan pembelajaran', 'opening' => 'Kegiatan pembuka', 'core' => 'Kegiatan inti', 'closing' => 'Kegiatan penutup', 'materials' => 'Alat & bahan', 'assessment' => 'Rencana penilaian'] as $field => $label)
                    @if ($detail->{$field})
                        <div><p class="font-semibold text-tinta">{{ $label }}</p><p class="mt-1 whitespace-pre-line text-slate-600">{{ $detail->{$field} }}</p></div>
                    @endif
                @endforeach
                @php $indicators = $detail->indicators(); @endphp
                @if ($indicators->isNotEmpty())
                    <div>
                        <p class="font-semibold text-tinta">Indikator perkembangan</p>
                        <ul class="mt-1 space-y-1">
                            @foreach ($indicators as $ind)
                                <li class="flex gap-2"><x-badge>{{ $ind->aspect?->code }}</x-badge><span class="text-slate-600">{{ $ind->description }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if ($detail->type === 'rppm')
                    <div>
                        <div class="flex items-center justify-between">
                            <p class="font-semibold text-tinta">RPPH turunan</p>
                            @if ($canWrite)<x-button size="sm" variant="secondary" icon="plus" wire:click="create('rpph', {{ $detail->id }})">Buat RPPH</x-button>@endif
                        </div>
                        <ul class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-100">
                            @forelse ($detail->dailyPlans as $d)
                                <li class="flex justify-between px-3 py-2"><span>{{ tanggal($d->start_date, 'l, d M') }} · {{ $d->sub_theme ?: $d->theme }}</span><x-badge :color="$d->status_color">{{ $d->status_label }}</x-badge></li>
                            @empty
                                <li class="px-3 py-3 text-slate-500">Belum ada RPPH.</li>
                            @endforelse
                        </ul>
                    </div>
                @endif
                @if ($canReview && $detail->status === 'submitted' && $detail->created_by !== auth()->id())
                    <x-textarea label="Catatan tinjauan" wire:model="reviewNote" rows="2" placeholder="Wajib diisi bila meminta revisi" />
                @endif
            </div>
        @endif
        <x-slot:footer>
            @if ($detail && $canWrite && $detail->isEditable() && $detail->created_by === auth()->id())
                <x-button variant="secondary" icon="trash-2" class="mr-auto" wire:click="delete({{ $detail->id }})" wire:confirm="Hapus rencana ini?">Hapus</x-button>
            @endif
            @if ($detail && $canWrite)
                <x-button variant="secondary" icon="file-check" wire:click="create('{{ $detail->type }}', null, {{ $detail->id }})">Duplikat</x-button>
            @endif
            @if ($detail && $canReview && $detail->status === 'submitted' && $detail->created_by !== auth()->id())
                <x-button variant="secondary" wire:click="review('revision')">Minta revisi</x-button>
                <x-button icon="stamp" wire:click="review('approved')">Setujui</x-button>
            @else
                <x-button variant="secondary" x-on:click="open = false">Tutup</x-button>
            @endif
        </x-slot:footer>
    </x-modal>

    {{-- Form --}}
    <x-modal wire:model="showForm" :title="($editingId ? 'Ubah ' : 'Buat ').strtoupper($form['type'] ?? 'rppm')" max-width="max-w-4xl">
        <form wire:submit="save" id="plan-form" class="grid gap-4 sm:grid-cols-4">
            <x-select label="Jenis" wire:model.live="form.type" :options="\App\Models\LessonPlan::TYPES" />
            <x-select label="Kelompok" wire:model="form.class_group_id" :options="$groups" placeholder="Pilih" />
            <x-input label="Mulai" type="date" wire:model="form.start_date" />
            <x-input label="Selesai" type="date" wire:model="form.end_date" />
            <x-input label="Tema" wire:model="form.theme" list="theme-list" required class="sm:col-span-2" placeholder="mis. Diriku, Keluargaku, Lingkunganku" />
            <datalist id="theme-list">@foreach ($themes as $t)<option value="{{ $t }}"></option>@endforeach</datalist>
            <x-input label="Subtema" wire:model="form.sub_theme" />
            @if (($form['type'] ?? '') === 'rpph')
                <x-select label="Bagian dari RPPM" wire:model="form.parent_id" :options="$rppms" placeholder="—" />
            @else
                <x-input label="Minggu ke-" type="number" wire:model="form.week_number" />
            @endif
            <x-textarea label="Tujuan pembelajaran" wire:model="form.objectives" rows="2" class="sm:col-span-4" />

            <div class="sm:col-span-4">
                <span class="form-label">Indikator perkembangan yang dituju</span>
                <div class="grid max-h-56 gap-3 overflow-y-auto rounded-xl border border-slate-200 p-3 sm:grid-cols-2">
                    @foreach ($aspects as $aspect)
                        <div>
                            <p class="mb-1 text-xs font-bold uppercase text-slate-500">{{ $aspect->name }}</p>
                            @foreach ($aspect->indicators as $ind)
                                <x-checkbox wire:model="form.indicator_ids" value="{{ $ind->id }}" class="mb-1.5"><span class="font-normal">{{ $ind->description }}</span></x-checkbox>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

            <x-textarea label="Kegiatan pembuka" wire:model="form.opening" rows="3" class="sm:col-span-2" placeholder="Salam, doa, bernyanyi, apersepsi..." />
            <x-textarea label="Kegiatan penutup" wire:model="form.closing" rows="3" class="sm:col-span-2" placeholder="Recalling, doa pulang, pesan untuk rumah..." />
            <x-textarea label="Kegiatan inti" wire:model="form.core" rows="5" class="sm:col-span-4" placeholder="Main sentra / kegiatan inti beserta langkah-langkahnya" />
            <x-textarea label="Alat & bahan" wire:model="form.materials" rows="2" class="sm:col-span-2" />
            <x-textarea label="Rencana penilaian" wire:model="form.assessment" rows="2" class="sm:col-span-2" placeholder="Observasi, catatan anekdot, hasil karya..." />
            <x-checkbox wire:model="form.is_template" label="Jadikan templat" description="Guru lain dapat memakai rencana ini sebagai dasar." class="sm:col-span-4" />
        </form>
        <x-slot:footer>
            <x-button variant="secondary" x-on:click="open = false">Batal</x-button>
            <x-button variant="secondary" type="submit" form="plan-form" icon="save" wire:target="save">Simpan draf</x-button>
            <x-button icon="send" wire:click="save(true)" wire:target="save">Simpan & ajukan</x-button>
        </x-slot:footer>
    </x-modal>
</div>
