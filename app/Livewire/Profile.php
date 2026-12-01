<?php

namespace App\Livewire;

use App\Livewire\Concerns\Toasts;
use App\Services\MediaService;
use App\Support\UploadPreview;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Profil Saya')]
class Profile extends Component
{
    use Toasts, WithFileUploads;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public $avatar;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $u = auth()->user();
        $this->name = $u->name;
        $this->email = $u->email;
        $this->phone = (string) $u->phone;
    }

    public function saveProfile(): void
    {
        $user = auth()->user();
        $data = $this->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:120', Rule::unique('users')->ignore($user->id)],
            'phone' => 'nullable|string|max:30',
            'avatar' => ['nullable', 'image', 'mimes:'.UploadPreview::BROWSER_IMAGE_MIMES, 'max:2048', MediaService::rule()],
        ], [], ['name' => 'nama', 'phone' => 'nomor HP']);

        unset($data['avatar']);
        $previousAvatar = $user->avatar;
        if ($this->avatar) {
            $data['avatar'] = app(MediaService::class)->store($this->avatar, 'avatars', 'public', 'profile', 'avatar');
        }

        $user->update($data);
        if ($this->avatar && $previousAvatar) {
            app(MediaService::class)->delete($previousAvatar);
        }
        $this->avatar = null;
        $this->toast('Profil diperbarui.');
    }

    public function savePassword(): void
    {
        $this->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [], ['current_password' => 'kata sandi saat ini', 'password' => 'kata sandi baru']);

        auth()->user()->update(['password' => Hash::make($this->password)]);
        $this->reset(['current_password', 'password', 'password_confirmation']);
        $this->toast('Kata sandi berhasil diganti.');
    }

    public function render()
    {
        return view('livewire.profile');
    }
}
