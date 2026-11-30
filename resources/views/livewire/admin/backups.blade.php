<div>
    <x-page-header title="Cadangan data" subtitle="Database dan semua berkas unggahan dicadangkan otomatis setiap hari pukul 01.00. Simpan salinan secara berkala di luar server (flashdisk / Google Drive).">
        <x-button icon="database" wire:click="backupNow">Buat cadangan sekarang</x-button>
    </x-page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-stat label="Cadangan terakhir" :value="$lastRun ? $lastRun->diffForHumans() : 'Belum ada'" icon="history" :hint="$lastRun?->translatedFormat('d M Y H:i')" :color="$lastRun && $lastRun->gt(now()->subDays(2)) ? 'brand' : 'rose'" />
        <x-stat label="Jumlah disimpan" :value="$backups->count().' / '.$keep" icon="database" color="langit" hint="Batas diatur di Pengaturan › Penomoran" />
        <x-stat label="Total ukuran" :value="number_format($totalSize / 1048576, 1, ',', '.').' MB'" icon="hourglass" color="violet" />
    </div>

    @if (! $lastRun || $lastRun->lt(now()->subDays(2)))
        <x-alert type="warning" class="mb-6">
            Cadangan otomatis belum berjalan dalam 2 hari terakhir. Pastikan penjadwal aktif di server:
            <code class="rounded bg-white/70 px-1.5 py-0.5 text-xs">* * * * * cd /path-ke-proyek && php artisan schedule:run</code>
        </x-alert>
    @endif

    <x-card title="Daftar cadangan" :padding="false">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Berkas</th><th>Dibuat</th><th class="text-right">Ukuran</th><th></th></tr></thead>
                <tbody>
                    @forelse ($backups as $b)
                        <tr wire:key="b-{{ $b['name'] }}">
                            <td class="font-mono text-sm">{{ $b['name'] }}</td>
                            <td class="text-sm">{{ $b['created_at']->translatedFormat('l, d M Y H:i') }}</td>
                            <td class="text-right text-sm">{{ number_format($b['size'] / 1048576, 2, ',', '.') }} MB</td>
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ route('admin.backups.download', $b['name']) }}" class="btn-icon" title="Unduh"><x-icon name="download" class="size-4" /></a>
                                <button type="button" class="btn-icon hover:text-rose-600" wire:click="delete('{{ $b['name'] }}')" wire:confirm="Hapus cadangan ini secara permanen?" title="Hapus"><x-icon name="trash-2" class="size-4" /></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty icon="database" title="Belum ada cadangan" text="Klik “Buat cadangan sekarang” untuk membuat cadangan pertama." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    <x-card title="Cara memulihkan" class="mt-6">
        <ol class="list-decimal space-y-1 pl-5 text-sm text-slate-600">
            <li>Ekstrak berkas ZIP cadangan.</li>
            <li>Impor <code>database.sql</code> ke database kosong (phpMyAdmin › Import, atau <code>mysql nama_db &lt; database.sql</code>).</li>
            <li>Salin isi folder <code>berkas/private</code> ke <code>storage/app/private</code> dan <code>berkas/public</code> ke <code>storage/app/public</code>.</li>
            <li>Jalankan <code>php artisan optimize:clear</code>.</li>
        </ol>
    </x-card>
</div>
