<div>
    <x-page-header title="Pengaturan sekolah" subtitle="Perubahan langsung tampil di website, kop surat, kuitansi, dan laporan." />

    <nav class="mb-6 flex gap-6 overflow-x-auto border-b border-slate-200">
        @foreach (['identitas' => 'Identitas & logo', 'website' => 'Konten website', 'kontak' => 'Kontak & media sosial', 'keuangan' => 'Pembayaran & presensi', 'penomoran' => 'Format penomoran'] as $key => $label)
            <button type="button" wire:click="$set('tab', '{{ $key }}')" @class(['tab shrink-0', 'active' => $tab === $key])>{{ $label }}</button>
        @endforeach
    </nav>

    <form wire:submit="save">
        <x-card>
            <div class="grid gap-5 md:grid-cols-2">
                @if ($tab === 'identitas')
                    <div class="flex items-center gap-4 md:col-span-2">
                        @if ($logo)<img src="{{ $logo->temporaryUrl() }}" class="size-16 rounded-2xl object-contain ring-1 ring-slate-100" alt="">@else<x-logo class="size-16 rounded-2xl ring-1 ring-slate-100" />@endif
                        <label class="btn btn-secondary btn-sm cursor-pointer"><x-icon name="upload" class="size-4" /> Unggah logo<input type="file" wire:model="logo" accept="image/*" class="sr-only"></label>
                        <span class="text-xs text-slate-500">PNG persegi, latar transparan, maks. 1 MB</span>
                    </div>
                @endif
                @foreach (\App\Livewire\Admin\Settings::GROUPS[$tab] as $key => [$label, $type])
                    @if ($type === 'textarea')
                        <x-textarea :label="$label" wire:model="s.{{ $key }}" :rows="in_array($key, ['mission', 'programs', 'facilities', 'history']) ? 5 : 3" class="md:col-span-2" />
                    @else
                        <x-input :label="$label" wire:model="s.{{ $key }}" />
                    @endif
                @endforeach
            </div>
        </x-card>
        <div class="mt-6 flex justify-end"><x-button type="submit" icon="save" wire:target="save,logo">Simpan pengaturan</x-button></div>
    </form>
</div>
