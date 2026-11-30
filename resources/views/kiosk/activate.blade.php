<x-layouts.bare title="Aktivasi Kios Presensi">
    <div class="flex min-h-dvh items-center justify-center px-4 py-10">
        <div class="card w-full max-w-md p-8 text-center">
            <x-logo class="mx-auto size-16" />
            @if ($kiosk)
                <span class="mx-auto mt-6 flex size-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-icon name="monitor-smartphone" class="size-7" /></span>
                <h1 class="mt-4 font-display text-2xl font-semibold">Jadikan perangkat ini kios presensi?</h1>
                <p class="mt-2 text-sm text-slate-600">Perangkat ini akan menampilkan QR presensi untuk <strong>{{ $kiosk->name }}</strong>{{ $kiosk->location ? ' ('.$kiosk->location.')' : '' }}. Perangkat kios sebelumnya (bila ada) otomatis terlepas.</p>
                <ul class="mt-5 space-y-2 rounded-2xl bg-slate-50 p-4 text-left text-sm text-slate-600">
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 text-brand-600" /> Gunakan tablet/HP milik sekolah yang diletakkan di dekat pintu masuk.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 text-brand-600" /> Jangan hapus data/cookie browser ini, agar kios tetap aktif (berlaku 1 tahun).</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 text-brand-600" /> Atur layar agar tidak mati otomatis saat jam presensi.</li>
                </ul>
                <form method="POST" action="{{ route('kiosk.activate.store', $token) }}" class="mt-6">
                    @csrf
                    <x-button type="submit" icon="power" class="w-full justify-center">Aktifkan perangkat ini</x-button>
                </form>
            @else
                <span class="mx-auto mt-6 flex size-14 items-center justify-center rounded-2xl bg-rose-50 text-rose-600"><x-icon name="link" class="size-7" /></span>
                <h1 class="mt-4 font-display text-2xl font-semibold">Link aktivasi tidak berlaku</h1>
                <p class="mt-2 text-sm text-slate-600">Link sudah dipakai, sudah lebih dari 24 jam, atau kiosnya dinonaktifkan. Minta admin/TU membuat link aktivasi baru di menu <strong>Kepegawaian → Kios Presensi</strong>.</p>
            @endif
        </div>
    </div>
</x-layouts.bare>
