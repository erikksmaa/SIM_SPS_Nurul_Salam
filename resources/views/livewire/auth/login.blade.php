<div>
    <h1 class="text-center font-display text-2xl font-semibold text-tinta">Assalamu'alaikum</h1>
    <p class="mt-2 text-center text-sm text-slate-500">Masuk untuk guru, staf, dan orang tua.</p>

    @if (session('error'))<x-alert type="danger" class="mt-6">{{ session('error') }}</x-alert>@endif
    @if (session('status'))<x-alert type="success" class="mt-6">{{ session('status') }}</x-alert>@endif

    <form wire:submit="login" class="mt-8 space-y-5">
        <x-input label="Email" type="email" wire:model="email" autocomplete="username" autofocus />
        <div x-data="{ show: false }">
            <div class="mb-1.5 flex items-center justify-between">
                <label for="password" class="form-label mb-0">Kata sandi</label>
                <a href="{{ route('password.request') }}" class="text-sm font-semibold text-brand-700 hover:underline">Lupa kata sandi?</a>
            </div>
            <div class="relative">
                <input id="password" :type="show ? 'text' : 'password'" wire:model="password" autocomplete="current-password" @class(['form-control pr-11', 'is-invalid' => $errors->has('password')])>
                <button type="button" x-on:click="show = !show" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-slate-400 hover:text-slate-600" aria-label="Tampilkan kata sandi">
                    <x-icon name="eye" class="size-4" x-show="!show" /><x-icon name="eye-off" class="size-4" x-show="show" x-cloak />
                </button>
            </div>
            @error('password')<p class="form-error">{{ $message }}</p>@enderror
        </div>
        <x-checkbox wire:model="remember" label="Ingat saya di perangkat ini" />
        <x-button type="submit" wire:target="login" class="w-full py-3">Masuk</x-button>
    </form>

    @if (app()->environment('local'))
        <div class="mt-8 rounded-2xl bg-kabut p-4 text-xs text-slate-600">
            <p class="font-semibold text-tinta">Akun demo (kata sandi: password)</p>
            <div class="mt-2 grid grid-cols-2 gap-1">
                @foreach (['admin', 'kepsek', 'guru', 'tu', 'bendahara', 'wali'] as $r)
                    <button type="button" class="rounded-lg px-2 py-1 text-left hover:bg-white" x-on:click="$wire.email = '{{ $r }}@sps.test'; $wire.password = 'password'">{{ $r }}@sps.test</button>
                @endforeach
            </div>
        </div>
    @endif
</div>
