<div>
    <h1 class="text-center font-display text-2xl font-semibold text-tinta">Lupa kata sandi</h1>
    <p class="mt-2 text-center text-sm text-slate-500">Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>

    @if ($sent)
        <x-alert type="success" class="mt-6">Jika email tersebut terdaftar, tautan reset kata sandi sudah dikirim. Periksa kotak masuk atau folder spam.</x-alert>
    @else
        <form wire:submit="send" class="mt-8 space-y-5">
            <x-input label="Email" type="email" wire:model="email" autofocus />
            <x-button type="submit" wire:target="send" class="w-full py-3">Kirim tautan reset</x-button>
        </form>
    @endif
    <a href="{{ route('login') }}" class="mt-6 inline-flex items-center gap-1 text-sm font-semibold text-brand-700"><x-icon name="arrow-left" class="size-4" /> Kembali ke halaman masuk</a>
</div>
