<div>
    <x-page-header title="Pengguna" subtitle="Satu pengguna bisa memiliki beberapa peran pegawai. Izin tiap peran diatur di halaman Peran & hak akses.">
        @can('hak_akses.lihat')<x-button variant="secondary" icon="key-round" :href="route('admin.roles')">Peran & hak akses</x-button>@endcan
        @can('pengguna.kelola')<x-button icon="plus" wire:click="create">Tambah pengguna</x-button>@endcan
    </x-page-header>

    @if ($credential)
        <x-alert type="success" icon="key-round" class="mb-6">Kredensial untuk <strong>{{ $credential['email'] }}</strong>: kata sandi <strong class="font-mono">{{ $credential['password'] }}</strong>. Sampaikan secara pribadi; pesan ini hanya tampil sekali.</x-alert>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($allRoles as $r)
            <button type="button" wire:click="$set('filter.peran', '{{ $table->state['peran'] === $r->name ? '' : $r->name }}')" @class(['card p-4 text-left transition', 'ring-2 ring-brand-500' => $table->state['peran'] === $r->name])>
                <p class="truncate text-xs text-slate-500">{{ $r->display_name }}</p><p class="font-display text-2xl font-semibold">{{ $r->users_count }}</p>
            </button>
        @endforeach
    </div>

    <x-card :padding="false">
        <x-table.toolbar :table="$table" />
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <x-table.th-sort :table="$table" column="name">Pengguna</x-table.th-sort>
                        <th>Peran</th>
                        <x-table.th-sort :table="$table" column="last_login_at">Login terakhir</x-table.th-sort>
                        <th>Status</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $u)
                        <tr wire:key="u-{{ $u->id }}">
                            <td><div class="flex items-center gap-3"><x-avatar :name="$u->name" :src="$u->avatar_thumb_url" /><span><span class="block font-semibold">{{ $u->name }}</span><span class="text-xs text-slate-500">{{ $u->email }}</span></span></div></td>
                            <td><div class="flex flex-wrap gap-1">@forelse ($u->roles as $r)<x-badge :color="$r->name === $portalRole ? 'pink' : 'brand'">{{ $r->display_name }}</x-badge>@empty<span class="text-sm text-slate-400">Tanpa peran</span>@endforelse</div></td>
                            <td class="text-sm text-slate-500">{{ $u->last_login_at?->diffForHumans() ?? 'Belum pernah' }}</td>
                            <td>@if ($u->is_active)<x-badge color="emerald" dot>Aktif</x-badge>@else<x-badge color="rose">Nonaktif</x-badge>@endif</td>
                            <td class="text-right whitespace-nowrap">
                                <button type="button" class="btn-icon" wire:click="edit({{ $u->id }})" title="Ubah"><x-icon name="pencil" class="size-4" /></button>
                                <button type="button" class="btn-icon" wire:click="resetPassword({{ $u->id }})" wire:confirm="Reset kata sandi {{ $u->name }}?" title="Reset kata sandi"><x-icon name="key-round" class="size-4" /></button>
                                @if ($u->id !== auth()->id())
                                    <button type="button" class="btn-icon" wire:click="toggleActive({{ $u->id }})" title="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"><x-icon :name="$u->is_active ? 'user-x' : 'user-check'" class="size-4" /></button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <x-table.empty :table="$table" colspan="5" icon="users" title="Belum ada pengguna" />
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-table.footer :rows="$users" />
    </x-card>

    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah pengguna' : 'Pengguna baru'">
        <form wire:submit="save" id="user-form" class="grid gap-4">
            <x-input label="Nama" wire:model="form.name" />
            <x-input label="Email" type="email" wire:model="form.email" />
            <x-input label="No. HP" wire:model="form.phone" />
            <fieldset>
                <legend class="form-label">Peran</legend>
                <div class="grid gap-1.5 rounded-xl border border-slate-200 p-3 sm:grid-cols-2">
                    @foreach ($allRoles as $r)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-slate-50">
                            <input type="checkbox" value="{{ $r->name }}" wire:model="form.roles" class="size-4 accent-brand-700"> {{ $r->display_name }}
                        </label>
                    @endforeach
                </div>
                <p class="form-hint">Peran orang tua/wali tidak bisa digabung dengan peran pegawai.</p>
                @error('form.roles')<p class="form-error">{{ $message }}</p>@enderror
            </fieldset>
            <x-checkbox wire:model="form.is_active" label="Akun aktif" />
            @unless ($editingId)<p class="form-hint">Kata sandi awal dibuat acak dan ditampilkan setelah disimpan.</p>@endunless
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="user-form" wire:target="save">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
