<div>
    <h1 class="text-center font-display text-2xl font-semibold text-tinta">Buat kata sandi baru</h1>
    <p class="mt-2 text-center text-sm text-slate-500">Gunakan minimal 8 karakter yang mudah Anda ingat namun sulit ditebak.</p>
    <form wire:submit="save" class="mt-8 space-y-5">
        <x-input label="Email" type="email" wire:model="email" />
        <x-input label="Kata sandi baru" type="password" wire:model="password" autocomplete="new-password" />
        <x-input label="Ulangi kata sandi" type="password" wire:model="password_confirmation" autocomplete="new-password" />
        <x-button type="submit" wire:target="save" class="w-full py-3">Simpan kata sandi</x-button>
    </form>
</div>
