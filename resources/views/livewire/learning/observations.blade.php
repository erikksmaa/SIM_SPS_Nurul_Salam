<div>
    <x-page-header title="Observasi perkembangan" subtitle="Skala: BB belum berkembang · MB mulai berkembang · BSH sesuai harapan · BSB sangat baik">
        <x-select wire:model.live="groupId" class="w-48">@foreach ($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</x-select>
        @if ($canWrite)<x-button icon="plus" wire:click="create">Catat observasi</x-button>@endif
    </x-page-header>

    <div class="grid gap-6 xl:grid-cols-[300px_1fr]">
        <x-card title="Kelengkapan semester ini" subtitle="Jumlah aspek yang sudah diobservasi" :padding="false">
            <ul class="max-h-[32rem] divide-y divide-slate-100 overflow-y-auto">
                @foreach ($students as $s)
                    @php $n = $coverage[$s->id] ?? 0; @endphp
                    <li>
                        <button type="button" wire:click="$set('filter.anak', '{{ $table->state['anak'] == $s->id ? '' : $s->id }}')" @class(['flex w-full items-center gap-3 px-5 py-2.5 text-left text-sm hover:bg-slate-50', 'bg-brand-50' => $table->state['anak'] == $s->id])>
                            <span class="min-w-0 flex-1 truncate font-medium">{{ $s->nickname ?: $s->name }}</span>
                            <span class="flex gap-0.5">@for ($i = 0; $i < count($aspects); $i++)<span @class(['size-2 rounded-full', 'bg-brand-500' => $i < $n, 'bg-slate-200' => $i >= $n])></span>@endfor</span>
                        </button>
                    </li>
                @endforeach
            </ul>
        </x-card>

        <div>
            <div class="mb-4 flex flex-wrap gap-2">
                <button type="button" wire:click="$set('filter.aspek', '')" @class(['rounded-full px-3.5 py-1.5 text-sm font-semibold', 'bg-brand-700 text-white' => $table->state['aspek'] === '', 'bg-white ring-1 ring-slate-200' => $table->state['aspek'] !== ''])>Semua aspek</button>
                @foreach ($aspects as $a)
                    <button type="button" wire:click="$set('filter.aspek', '{{ $a->id }}')" @class(['rounded-full px-3.5 py-1.5 text-sm font-semibold', 'bg-brand-700 text-white' => $table->state['aspek'] == $a->id, 'bg-white ring-1 ring-slate-200' => $table->state['aspek'] != $a->id])>{{ $a->code }}</button>
                @endforeach
            </div>

            <x-card :padding="false" class="mb-4">
                <x-table.toolbar :table="$table" sort-menu :bordered="false" />
            </x-card>

            <div class="space-y-3">
                @forelse ($observations as $o)
                    <div class="card flex gap-4 p-4" wire:key="o-{{ $o->id }}">
                        @if ($o->photo_url)<img src="{{ $o->photo_thumb_url }}" alt="" class="size-20 shrink-0 rounded-xl object-cover" loading="lazy">@endif
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold">{{ $o->student->name }}</span>
                                <x-badge color="slate">{{ $o->aspect->name }}</x-badge>
                                <x-badge :color="$o->level_color" title="{{ $o->level_label }}">{{ $o->level }}</x-badge>
                                @if ($o->in_portfolio)<x-badge color="violet"><x-icon name="folder-heart" class="size-3" /> Portofolio</x-badge>@endif
                            </div>
                            <p class="mt-1.5 text-sm">{{ $o->note }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ \App\Models\Observation::TYPES[$o->type] }} · {{ tanggal($o->observed_at, 'd M Y') }} · {{ $o->recorder?->name }}@if ($o->indicator) · {{ $o->indicator->description }}@endif</p>
                        </div>
                        @if ($canWrite && $o->recorded_by === auth()->id())
                            <button type="button" class="btn-icon size-8 hover:text-rose-600" wire:click="delete({{ $o->id }})" wire:confirm="Hapus observasi ini?" aria-label="Hapus"><x-icon name="trash-2" class="size-4" /></button>
                        @endif
                    </div>
                @empty
                    <x-card><x-table.empty :table="$table" :row="false" icon="sparkles" title="Belum ada observasi" text="Observasi menjadi bahan utama draf laporan perkembangan semester." /></x-card>
                @endforelse
            </div>
            @if ($observations->total())<x-card :padding="false" class="mt-5"><x-table.footer :rows="$observations" :bordered="false" /></x-card>@endif
        </div>
    </div>

    <x-modal wire:model="showForm" title="Catat observasi" max-width="max-w-2xl">
        <form wire:submit="save" id="obs-form" class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <span class="form-label">Anak yang diamati <span class="font-normal text-slate-500">(bisa lebih dari satu untuk kegiatan kelompok)</span></span>
                <div class="grid max-h-44 grid-cols-2 gap-1 overflow-y-auto rounded-xl border border-slate-200 p-2 sm:grid-cols-3">
                    @foreach ($students as $s)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-slate-50">
                            <input type="checkbox" value="{{ $s->id }}" wire:model="form.student_ids" class="size-4 accent-brand-700"> {{ $s->nickname ?: $s->name }}
                        </label>
                    @endforeach
                </div>
                @error('form.student_ids')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <x-select label="Aspek perkembangan" wire:model.live="form.development_aspect_id" :options="$aspects->pluck('name', 'id')" />
            <x-select label="Indikator" wire:model="form.development_indicator_id" :options="$indicators->pluck('description', 'id')" placeholder="Pilih indikator (opsional)" />
            <x-select label="Jenis penilaian" wire:model="form.type" :options="\App\Models\Observation::TYPES" />
            <x-input label="Tanggal" type="date" wire:model="form.observed_at" />
            <div class="sm:col-span-2">
                <span class="form-label">Capaian</span>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach (\App\Models\Observation::LEVELS as $code => [$label])
                        <label class="cursor-pointer">
                            <input type="radio" wire:model="form.level" value="{{ $code }}" class="peer sr-only">
                            <span class="block rounded-xl border border-slate-200 p-3 text-center peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:ring-2 peer-checked:ring-brand-100">
                                <span class="block font-display text-lg font-semibold">{{ $code }}</span><span class="text-[11px] leading-tight text-slate-500">{{ $label }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>
            <x-textarea label="Catatan observasi" wire:model="form.note" rows="3" placeholder="Tuliskan perilaku yang teramati secara objektif" class="sm:col-span-2" />
            <x-file-input label="Foto hasil karya / bukti (opsional)" wire:model="photo" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG atau WebP, maks. 4 MB" class="sm:col-span-2" :file="$photo" />
            <x-checkbox wire:model="form.in_portfolio" label="Masukkan ke portofolio digital anak" class="sm:col-span-2" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="obs-form" wire:target="save,photo">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
