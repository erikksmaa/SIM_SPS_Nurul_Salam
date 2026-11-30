<div>
    <x-page-header :title="'Pesan tentang '.($child->nickname ?: $child->name)" subtitle="Hubungi guru kelompok secara pribadi. Untuk izin/sakit gunakan menu Kehadiran & Izin." />

    <x-card :title="$child->classGroup?->name ?? 'Belum ada kelompok'" :subtitle="'Guru: '.($participants->reject(fn ($u) => $u->isParent())->pluck('name')->implode(', ') ?: '-')" :padding="false">
        @if (! $child->classGroup)
            <x-empty icon="message-circle" title="Anak belum ditempatkan di kelompok" text="Pesan dapat dikirim setelah anak memiliki guru kelompok." />
        @else
            @include('livewire.partials.message-thread')
        @endif
    </x-card>
</div>
