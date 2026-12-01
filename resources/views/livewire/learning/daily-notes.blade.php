<div>
    <x-page-header title="Buku penghubung" subtitle="Isi singkat setiap hari — wali membaca dan bisa menanggapi dari portal.">
        <x-select wire:model.live="groupId" class="w-48">@foreach ($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</x-select>
        <x-input type="date" wire:model.live="date" max="{{ today()->toDateString() }}" class="w-44" />
    </x-page-header>

    <div class="card mb-5 flex flex-wrap items-end gap-3 p-4">
        <x-input label="Perlengkapan yang perlu dibawa besok (untuk semua anak)" wire:model="bulkSupplies" placeholder="Contoh: baju ganti dan botol minum" class="min-w-64 flex-1" />
        <x-button variant="secondary" wire:click="applySupplies">Terapkan ke semua</x-button>
    </div>

    <x-card :padding="false" class="mb-5">
        <x-table.toolbar :table="$table" :per-page="false" :bordered="false" />
    </x-card>

    <form wire:submit="save" class="space-y-3">
        @if ($students->isEmpty())
            <x-card><x-table.empty :table="$table" :row="false" icon="notebook-pen" title="Belum ada anak di kelompok ini" /></x-card>
        @endif
        @foreach ($students as $id => $s)
            @php $n = $notes[$id] ?? null; @endphp
            @if ($n)
                <div class="card p-4" wire:key="n-{{ $id }}">
                    <div class="grid gap-4 lg:grid-cols-[200px_1fr]">
                        <div class="flex items-center gap-3 lg:items-start">
                            <x-avatar :name="$s->name" :src="$s->photo_thumb_url" />
                            <div class="min-w-0"><p class="truncate font-semibold">{{ $s->nickname ?: $s->name }}</p>@if ($s->allergies)<p class="text-xs text-rose-600">Alergi {{ $s->allergies }}</p>@endif</div>
                        </div>
                        <div class="space-y-3">
                            <div class="flex flex-wrap gap-1.5">
                                @foreach (\App\Models\DailyNote::MOODS as $key => $label)
                                    <button type="button" wire:click="$set('notes.{{ $id }}.mood', '{{ $key }}')" @class(['inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm transition', 'bg-mentari text-tinta font-semibold' => $n['mood'] === $key, 'bg-slate-100 text-slate-600 hover:bg-slate-200' => $n['mood'] !== $key])><x-icon :name="\App\Models\DailyNote::MOOD_ICONS[$key]" class="size-4" /> {{ $label }}</button>
                                @endforeach
                            </div>
                            <div class="grid gap-3 sm:grid-cols-4">
                                <x-select wire:model="notes.{{ $id }}.meal" :options="\App\Models\DailyNote::MEALS" placeholder="Makan" />
                                <x-select wire:model="notes.{{ $id }}.drink" :options="['Cukup' => 'Minum cukup', 'Kurang' => 'Minum kurang']" placeholder="Minum" />
                                <x-select wire:model="notes.{{ $id }}.rest" :options="\App\Models\DailyNote::RESTS" placeholder="Istirahat" />
                                <x-input wire:model="notes.{{ $id }}.health" placeholder="Kondisi kesehatan" />
                            </div>
                            <div class="grid gap-3 sm:grid-cols-[2fr_1fr]">
                                <x-input wire:model="notes.{{ $id }}.teacher_note" placeholder="Catatan guru: perilaku, pencapaian kecil hari ini…" />
                                <x-input wire:model="notes.{{ $id }}.supplies" placeholder="Perlengkapan" />
                            </div>
                            @if ($reply = $replies[$id] ?? null)
                                <p class="rounded-xl bg-langit-soft/60 p-3 text-sm"><span class="font-semibold">Tanggapan wali:</span> {{ $reply->parent_reply }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        @endforeach

        @if (empty($notes))
            <x-card><x-empty icon="notebook-pen" title="Tidak ada anak di kelompok ini" /></x-card>
        @else
            <div class="sticky bottom-4 flex justify-end"><x-button type="submit" icon="save" wire:target="save" class="shadow-lg">Simpan buku penghubung</x-button></div>
        @endif
    </form>
</div>
