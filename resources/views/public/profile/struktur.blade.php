@if ($levels)
    <x-site.org-chart :levels="$levels" />
@else
    <x-site.empty icon="network" title="Struktur organisasi belum tersedia" text="Bagan struktur akan tampil setelah data pegawai dilengkapi." />
@endif
