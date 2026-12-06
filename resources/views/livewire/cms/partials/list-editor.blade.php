{{-- Editor daftar teks berulang untuk SchoolProfile. Variabel: $list (kunci), $label, $placeholder, $items, $canManage --}}
<div>
    <span class="form-label">{{ $label }}</span>
    <ol class="space-y-2">
        @foreach ($items as $index => $item)
            <li class="flex items-center gap-2" wire:key="{{ $list }}-{{ $index }}">
                <span class="w-6 shrink-0 text-right text-xs font-semibold text-slate-400">{{ $index + 1 }}</span>
                <input type="text" wire:model="lists.{{ $list }}.{{ $index }}" placeholder="{{ $placeholder }}" @disabled(! $canManage)
                       @class(['form-control', 'is-invalid' => $errors->has("lists.{$list}.{$index}")]) aria-label="{{ $label }} {{ $index + 1 }}">
                @if ($canManage)
                    <span class="flex shrink-0">
                        <button type="button" class="btn-icon size-8" wire:click="moveItem('{{ $list }}', {{ $index }}, -1)" @disabled($loop->first) aria-label="Naikkan"><x-icon name="chevron-up" class="size-4" /></button>
                        <button type="button" class="btn-icon size-8" wire:click="moveItem('{{ $list }}', {{ $index }}, 1)" @disabled($loop->last) aria-label="Turunkan"><x-icon name="chevron-down" class="size-4" /></button>
                        <button type="button" class="btn-icon size-8 hover:text-rose-600" wire:click="removeItem('{{ $list }}', {{ $index }})" aria-label="Hapus baris"><x-icon name="x" class="size-4" /></button>
                    </span>
                @endif
            </li>
        @endforeach
    </ol>
    @error("lists.{$list}.*")<p class="form-error">{{ $message }}</p>@enderror
    @if ($canManage)
        <button type="button" wire:click="addItem('{{ $list }}')" class="mt-2 ml-8 inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:underline"><x-icon name="plus" class="size-4" /> Tambah baris</button>
    @endif
</div>
