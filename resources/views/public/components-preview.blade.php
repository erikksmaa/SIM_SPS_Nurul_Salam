{{-- Katalog komponen website publik (hanya lingkungan lokal). Semua teks contoh buatan sendiri. --}}
<x-layouts.public title="Katalog komponen">
    <x-site.page-hero title="Katalog komponen website" lead="Contoh setiap komponen publik dengan data rekaan, untuk pengecekan tampilan desktop & HP." :breadcrumbs="['Pengembangan' => null]">
        <x-site.tabs-pill fade="from-kertas" :items="[
            ['label' => 'Komponen dasar', 'href' => '#dasar', 'active' => true],
            ['label' => 'Konten', 'href' => '#konten-contoh'],
            ['label' => 'Orang', 'href' => '#orang'],
        ]" />
    </x-site.page-hero>

    <div class="mx-auto max-w-7xl space-y-20 px-4 py-16 sm:px-6 lg:px-8">
        <section id="dasar" class="space-y-8">
            <x-site.section-title title="Judul seksi" lead="Judul 28–32 px dengan coretan kuning dan tautan di kanan." href="#dasar" />

            <div class="flex flex-wrap gap-2">
                <x-site.chip-filter label="Semua" :active="true" />
                <x-site.chip-filter label="Parenting" :count="3" />
                <x-site.chip-filter label="Gizi" :count="1" />
                <x-site.chip-filter label="Lomba" :count="0" />
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach (['kuning' => 'Informasi Libur', 'merah' => 'Penting', 'hijau' => 'Kegiatan', 'biru' => 'Parenting', 'coklat' => 'Umum'] as $color => $text)
                    <x-site.badge :color="$color">{{ $text }}</x-site.badge>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <x-site.date-block :date="today()" />
                <x-site.date-block :date="today()->addDays(12)" size="sm" />
                <a href="#" class="btn-ppdb">Daftar PPDB</a>
                <a href="#" class="btn-outline-pill"><x-icon name="lock" class="size-4" /> Masuk</a>
            </div>

            <x-site.info-strip :items="[
                ['icon' => 'id-card', 'label' => 'NPSN', 'value' => setting('npsn', '69878787')],
                ['icon' => 'badge-check', 'label' => 'Akreditasi', 'value' => 'B (Baik)'],
                ['icon' => 'book-open', 'label' => 'Kurikulum', 'value' => 'Kurikulum Merdeka PAUD'],
                ['icon' => 'building-2', 'label' => 'Berdiri sejak', 'value' => setting('founded_year', '2015')],
            ]" />
        </section>

        <section id="konten-contoh" class="space-y-10">
            <x-site.section-title title="Kartu & ilustrasi cadangan" lead="Dipakai bila berita, kegiatan, atau album belum punya foto." />
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([['newspaper', 'biru', 'Kabar sekolah'], ['palette', 'kuning', 'Kegiatan seni'], ['images', 'jambu', 'Album foto']] as [$icon, $tone, $label])
                    <x-site.card class="overflow-hidden">
                        <x-site.illustration :icon="$icon" :tone="$tone" class="aspect-[16/10] w-full" />
                        <div class="p-5">
                            <x-site.badge>{{ $label }}</x-site.badge>
                            <h3 class="mt-3 font-display text-xl font-bold">Judul kartu contoh</h3>
                            <p class="mt-1 text-slate-600">Ringkasan singkat dua baris untuk melihat jarak dan ukuran teks isi.</p>
                        </div>
                    </x-site.card>
                @endforeach
            </div>

            <div class="space-y-3">
                <x-site.doc-row title="Kalender Pendidikan Tahun Ajaran Ini" href="#" type="pdf" :updated="today()->subDays(5)" :downloads="18" />
                <x-site.doc-row title="Formulir Izin Tidak Masuk" href="#" type="docx" :updated="today()->subMonth()" :downloads="7" />
            </div>

            <div class="grid gap-10 lg:grid-cols-2">
                <x-site.timeline :items="[
                    ['icon' => 'trophy', 'tone' => 'kuning', 'eyebrow' => today()->year.' · Tingkat Kecamatan', 'title' => 'Juara Lomba Mewarnai', 'subtitle' => 'Ananda dari Kelompok B', 'text' => 'Hasil latihan bersama guru dan dukungan Ayah Bunda.'],
                    ['icon' => 'medal', 'tone' => 'biru', 'eyebrow' => (today()->year - 1).' · Tingkat Kabupaten', 'title' => 'Penampilan Tari Terbaik', 'subtitle' => 'Tim Kelompok A'],
                ]" />
                <div class="grid grid-cols-2 gap-8 rounded-3xl bg-brand-800 bg-titik p-8">
                    <x-site.polaroid caption="Pentas akhir tahun" icon="music" tone="kuning" tilt="left" />
                    <x-site.polaroid caption="Kunjungan kebun" icon="sprout" tone="hijau" tilt="right" class="mt-8" />
                </div>
            </div>

            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                <x-site.sticky-note quote="Contoh testimoni orang tua yang ditulis sendiri untuk menguji tampilan kertas tempel." name="Bunda Contoh" role="Orang tua Kelompok A" color="kuning" tilt="left" />
                <x-site.sticky-note quote="Laporan perkembangan mudah dibaca dari portal orang tua." name="Ayah Contoh" role="Orang tua Kelompok B" color="hijau" tilt="right" />
                <x-site.sticky-note quote="Guru sabar dan anak senang berangkat sekolah." name="Bunda Alumni" role="Orang tua alumni" color="jambu" tilt="left" />
            </div>
        </section>

        <section id="orang" class="space-y-10">
            <x-site.section-title title="Orang & struktur" lead="Avatar inisial pastel dipakai bila pegawai belum punya foto publik." />
            <div class="flex flex-wrap items-end gap-4">
                @foreach (['Siti Contoh', 'Nur Contoh', 'Ani Contoh', 'Lilis Contoh', 'Fajar Contoh'] as $i => $name)
                    <x-site.person :name="$name" :size="['sm', 'md', 'lg', 'xl', 'md'][$i]" />
                @endforeach
            </div>
            <x-site.org-chart :levels="[
                ['label' => 'Pimpinan', 'people' => [['name' => 'Kepala Contoh', 'role' => 'Kepala Sekolah']]],
                ['label' => 'Pendidik', 'people' => [['name' => 'Guru Satu', 'role' => 'Wali Kelompok Bermain'], ['name' => 'Guru Dua', 'role' => 'Wali Kelompok A'], ['name' => 'Guru Tiga', 'role' => 'Wali Kelompok B']]],
                ['label' => 'Tenaga kependidikan', 'people' => [['name' => 'Staf Satu', 'role' => 'Tata Usaha'], ['name' => 'Staf Dua', 'role' => 'Bendahara']]],
            ]" />
            <x-site.empty icon="search" title="Belum ada data" text="Contoh keadaan kosong yang ramah." />
        </section>
    </div>
</x-layouts.public>
