<div>
    <x-page-header title="Profil saya" :subtitle="auth()->user()->role_label" />
    <div class="grid gap-6 lg:grid-cols-2">
        <x-card title="Data akun">
            <form wire:submit="saveProfile" class="space-y-4">
                <div class="flex items-center gap-4">
                    <x-avatar :name="$name" :src="\App\Support\UploadPreview::url($avatar) ?? auth()->user()->avatar_thumb_url" size="size-16 text-lg" />
                    <label class="btn btn-secondary btn-sm cursor-pointer"><x-icon name="camera" class="size-4" /> Ganti foto<input type="file" wire:model="avatar" accept="image/*" class="sr-only"></label>
                    @error('avatar')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <x-input label="Nama" wire:model="name" />
                <x-input label="Email" type="email" wire:model="email" />
                <x-input label="No. HP / WhatsApp" wire:model="phone" />
                <x-button type="submit" wire:target="saveProfile,avatar">Simpan profil</x-button>
            </form>
        </x-card>
        <x-card title="Ganti kata sandi">
            <form wire:submit="savePassword" class="space-y-4">
                <x-input label="Kata sandi saat ini" type="password" wire:model="current_password" autocomplete="current-password" />
                <x-input label="Kata sandi baru" type="password" wire:model="password" autocomplete="new-password" hint="Minimal 8 karakter" />
                <x-input label="Ulangi kata sandi baru" type="password" wire:model="password_confirmation" autocomplete="new-password" />
                <x-button type="submit" wire:target="savePassword">Ganti kata sandi</x-button>
            </form>
        </x-card>
    </div>
</div>
