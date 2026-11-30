<div>
    <x-page-header title="Pengguna & hak akses" subtitle="Enam peran dengan dashboard dan menu masing-masing. Akses data dibatasi otomatis berdasarkan kelompok, penugasan, dan hubungan keluarga.">
        <x-button icon="plus" wire:click="create">Tambah pengguna</x-button>
    </x-page-header>

    @if ($credential)
        <x-alert type="success" icon="key-round" class="mb-6">Kredensial untuk <strong>{{ $credential['email'] }}</strong>: kata sandi <strong class="font-mono">{{ $credential['password'] }}</strong>. Sampaikan secara pribadi; pesan ini hanya tampil sekali.</x-alert>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach (\App\Models\User::ROLES as $key => $label)
            <button type="button" wire:click="$set('role', '{{ $role === $key ? '' : $key }}')" @class(['card p-4 text-left transition', 'ring-2 ring-brand-500' => $role === $key])>
                <p class="text-xs text-slate-500">{{ $label }}</p><p class="font-display text-2xl font-semibold">{{ $counts[$key] ?? 0 }}</p>
            </button>
        @endforeach
    </div>

    <x-card :padding="false">
        <x-slot:actions><x-search wire:model.live.debounce.400ms="search" placeholder="Nama / email..." class="w-64" /></x-slot:actions>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Pengguna</th><th>Peran</th><th>Login terakhir</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr wire:key="u-{{ $u->id }}">
                            <td><div class="flex items-center gap-3"><x-avatar :name="$u->name" :src="$u->avatar_url" /><span><span class="block font-semibold">{{ $u->name }}</span><span class="text-xs text-slate-500">{{ $u->email }}</span></span></div></td>
                            <td>{{ $u->role_label }}</td>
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
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4">{{ $users->links() }}</div>
    </x-card>

    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah pengguna' : 'Pengguna baru'">
        <form wire:submit="save" id="user-form" class="grid gap-4">
            <x-input label="Nama" wire:model="form.name" />
            <x-input label="Email" type="email" wire:model="form.email" />
            <x-input label="No. HP" wire:model="form.phone" />
            <x-select label="Peran" wire:model="form.role" :options="\App\Models\User::ROLES" />
            <x-checkbox wire:model="form.is_active" label="Akun aktif" />
            @unless ($editingId)<p class="form-hint">Kata sandi awal dibuat acak dan ditampilkan setelah disimpan.</p>@endunless
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="user-form" wire:target="save">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
