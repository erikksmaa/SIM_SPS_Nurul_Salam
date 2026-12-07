{{-- Akademik › Dokumen sekolah: filter kategori + cari di hero, daftar per kategori dengan tombol Unduh. --}}
<x-layouts.public title="Dokumen sekolah" description="KOSP, kalender pendidikan, SOP, tata tertib, program tahunan dan semester, serta formulir administrasi.">
    <x-site.page-hero title="Dokumen sekolah" lead="KOSP, kalender pendidikan, SOP, tata tertib, program tahunan dan semester, serta formulir administrasi." :breadcrumbs="['Akademik' => null]">
        <form method="GET" action="{{ route('site.documents') }}" class="flex flex-wrap gap-2" role="search">
            <label class="sr-only" for="doc-category">Kategori</label>
            <select id="doc-category" name="kategori" class="form-control w-full rounded-full bg-white sm:w-52">
                <option value="">Semua kategori</option>
                @foreach ($categories as $name)<option value="{{ $name }}" @selected($category === $name)>{{ $name }}</option>@endforeach
            </select>
            <label class="sr-only" for="doc-search">Cari dokumen</label>
            <input id="doc-search" type="search" name="cari" value="{{ $search }}" placeholder="Cari nama dokumen..." class="form-control min-w-0 flex-1 rounded-full bg-white sm:max-w-xs">
            <button type="submit" class="btn rounded-full bg-brand-800 px-6 text-white hover:bg-brand-900">Cari</button>
        </form>
    </x-site.page-hero>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8 lg:py-14">
        @forelse ($grouped as $name => $documents)
            <section @class(['mt-12' => ! $loop->first])>
                <h2 class="font-display text-xl font-bold text-tinta">{{ $name }}</h2>
                <div class="mt-4 space-y-3">
                    @foreach ($documents as $document)
                        <x-site.doc-row :title="$document->title" :href="route('site.documents.download', $document)" :type="$document->extension" :updated="$document->updated_at" :downloads="$document->download_count" />
                    @endforeach
                </div>
            </section>
        @empty
            <x-site.empty icon="file-text" :title="$search || $category ? 'Dokumen tidak ditemukan' : 'Belum ada dokumen'" :text="$search || $category ? 'Coba kata kunci atau kategori lain.' : 'Dokumen sekolah yang bisa diunduh akan tampil di sini.'" />
        @endforelse
    </div>
</x-layouts.public>
