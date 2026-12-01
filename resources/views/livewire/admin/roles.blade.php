<div>
    <x-page-header title="Peran & hak akses" subtitle="Atur apa yang boleh dilihat dan dikerjakan setiap peran. Satu pengguna bisa memiliki beberapa peran (diatur di halaman Pengguna).">
        @if ($canManage)<x-button icon="plus" wire:click="create">Peran baru</x-button>@endif
    </x-page-header>

    @error('role')<x-alert type="danger" class="mb-5">{{ $message }}</x-alert>@enderror

    <div class="grid gap-6 xl:grid-cols-[19rem_1fr]">
        <div class="space-y-6">
            <x-card title="Daftar peran" :padding="false">
                <ul class="divide-y divide-slate-100">
                    @foreach ($roles as $r)
                        <li wire:key="role-{{ $r->id }}" @class(['group flex items-center gap-2 px-4 py-3', 'bg-brand-50' => $selected?->id === $r->id])>
                            <button type="button" wire:click="selectRole({{ $r->id }})" class="min-w-0 flex-1 text-left">
                                <span class="flex items-center gap-2">
                                    <span class="truncate font-semibold">{{ $r->display_name }}</span>
                                    @if ($r->is_system)<x-badge color="slate">Bawaan</x-badge>@endif
                                </span>
                                <span class="text-xs text-slate-500">{{ $r->users_count }} pengguna · {{ $r->isPortalRole() ? 'portal orang tua' : $r->permissions_count.' izin' }}</span>
                            </button>
                            @if ($canManage && ! $r->isPortalRole())
                                <button type="button" class="btn-icon size-8" wire:click="create({{ $r->id }})" title="Salin peran"><x-icon name="copy" class="size-4" /></button>
                            @endif
                            @if ($canManage && ! $r->is_system)
                                <button type="button" class="btn-icon size-8 hover:text-rose-600" wire:click="deleteRole({{ $r->id }})"
                                        wire:confirm="Hapus peran {{ $r->display_name }}? {{ $r->users_count }} pengguna akan kehilangan peran ini." title="Hapus peran">
                                    <x-icon name="trash-2" class="size-4" />
                                </button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-card>

            <x-card title="Aturan yang dikunci">
                <ul class="space-y-3 text-sm text-slate-600">
                    @foreach ([
                        ['users-round', 'Guru hanya melihat data anak di kelompok yang diampunya.'],
                        ['heart-handshake', 'Orang tua/wali hanya melihat data anaknya sendiri, hanya lewat portal, dan perannya tidak bisa digabung dengan peran pegawai.'],
                        ['heart-pulse', 'Data kesehatan anak hanya bisa diubah TU dan guru kelompok anak tersebut.'],
                        ['stamp', 'Pengaju tidak bisa menyetujui pengajuannya sendiri (izin, surat, anggaran, RPPM/RPPH, laporan).'],
                        ['shield-check', 'Anda tidak bisa mencabut izin Pengguna dan Peran & hak akses dari akun sendiri.'],
                    ] as [$icon, $rule])
                        <li class="flex gap-3"><x-icon :name="$icon" class="mt-0.5 size-4 text-brand-600" /> <span>{{ $rule }}</span></li>
                    @endforeach
                </ul>
                <p class="mt-4 text-xs text-slate-500">Aturan ini berlaku di kode dan tidak bisa diubah dari matriks.</p>
            </x-card>
        </div>

        @if ($selected)
            <x-card :title="'Hak akses: '.$selected->display_name" :subtitle="$selected->description ?: ($selected->is_system ? 'Peran bawaan' : 'Peran buatan admin')" :padding="false">
                @if ($selected->isPortalRole())
                    <div class="p-5">
                        <x-alert type="info" icon="lock">Peran orang tua/wali hanya untuk Portal Orang Tua. Menu dan aksesnya tetap, tidak memakai izin back office, dan tidak bisa diatur dari matriks.</x-alert>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Modul</th>
                                    @foreach ($actions as $label)<th class="text-center">{{ $label }}</th>@endforeach
                                    @if ($canManage)<th></th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($modules as $group => $groupModules)
                                    <tr class="hover:bg-transparent"><td colspan="{{ count($actions) + 2 }}" class="bg-slate-50/70 py-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ $groups[$group] ?? $group }}</td></tr>
                                    @foreach ($groupModules as $module => $definition)
                                        <tr wire:key="m-{{ $module }}">
                                            <td class="font-medium text-tinta">{{ $definition['label'] }}</td>
                                            @foreach (array_keys($actions) as $action)
                                                <td class="text-center">
                                                    @if (array_key_exists($action, $definition['aksi']))
                                                        <input type="checkbox" wire:model="matrix.{{ $module }}:{{ $action }}" @checked($matrix["{$module}:{$action}"] ?? false) @disabled(! $canManage)
                                                               class="size-4 accent-brand-700" aria-label="{{ $definition['label'] }}: {{ $actions[$action] }}">
                                                    @else
                                                        <span class="text-slate-300" aria-hidden="true">—</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                            @if ($canManage)
                                                <td class="text-right"><button type="button" wire:click="toggleModule('{{ $module }}')" class="text-xs font-semibold whitespace-nowrap text-brand-700 hover:underline">Centang semua</button></td>
                                            @endif
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($canManage)
                        <div class="sticky bottom-0 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl border-t border-slate-100 bg-white/95 px-5 py-4 backdrop-blur">
                            <p class="text-xs text-slate-500">Perubahan berlaku untuk {{ $selected->users_count }} pengguna dan tercatat di audit.</p>
                            <x-button icon="save" wire:click="savePermissions" wire:target="savePermissions">Simpan hak akses</x-button>
                        </div>
                    @endif
                @endif
            </x-card>
        @endif
    </div>

    <x-modal wire:model="showForm" :title="$form['copy_from'] ? 'Salin peran' : 'Peran baru'">
        <form wire:submit="saveRole" id="role-form" class="grid gap-4">
            <x-input label="Nama peran" wire:model="form.label" placeholder="mis. Pembina Ekskul" />
            <x-textarea label="Keterangan (opsional)" wire:model="form.description" rows="2" />
            <p class="form-hint">{{ $form['copy_from'] ? 'Izin disalin dari peran asal dan bisa diubah setelah disimpan.' : 'Peran baru dimulai tanpa izin; centang izinnya di matriks setelah disimpan.' }}</p>
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="role-form" wire:target="saveRole">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
