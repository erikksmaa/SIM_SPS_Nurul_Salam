<div>
    <x-page-header title="Indikator perkembangan" subtitle="Enam aspek perkembangan anak usia dini. Sesuaikan indikator dengan kurikulum sekolah." />
    <div class="grid gap-6 lg:grid-cols-2">
        @foreach ($aspects as $aspect)
            <x-card :title="$aspect->code.' · '.$aspect->name" :padding="false">
                <ul class="divide-y divide-slate-100">
                    @foreach ($aspect->indicators as $ind)
                        <li class="flex items-start gap-3 px-5 py-3" wire:key="ind-{{ $ind->id }}">
                            <span class="w-12 shrink-0 font-mono text-xs text-slate-400">{{ $ind->code }}</span>
                            @if ($editingId === $ind->id)
                                <form wire:submit="saveEdit" class="flex flex-1 gap-2"><input wire:model="editText" class="form-control py-1.5"><x-button type="submit" size="sm">Simpan</x-button></form>
                            @else
                                <span @class(['flex-1 text-sm', 'text-slate-400 line-through' => ! $ind->is_active])>{{ $ind->description }}</span>
                                <button type="button" class="btn-icon size-7" wire:click="startEdit({{ $ind->id }})"><x-icon name="pencil" class="size-3.5" /></button>
                                <button type="button" class="btn-icon size-7" wire:click="toggle({{ $ind->id }})" title="{{ $ind->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"><x-icon :name="$ind->is_active ? 'eye-off' : 'eye'" class="size-3.5" /></button>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <form wire:submit="add({{ $aspect->id }})" class="flex gap-2 border-t border-slate-100 p-4">
                    <input wire:model="new.{{ $aspect->id }}" placeholder="Tambah indikator baru…" class="form-control">
                    <x-button type="submit" size="sm" icon="plus">Tambah</x-button>
                </form>
                @error('new.'.$aspect->id)<p class="form-error px-4 pb-3">{{ $message }}</p>@enderror
            </x-card>
        @endforeach
    </div>
</div>
