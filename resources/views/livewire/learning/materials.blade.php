<div>
    <x-page-header title="Materi pembelajaran" subtitle="ATP, modul ajar, RPP, media, dan video per kelas. Hanya materi berlabel Publik yang tampil di website; Wali tampil di portal orang tua kelas tersebut.">
        <x-button variant="secondary" icon="external-link" :href="route('site.learning')" target="_blank">Lihat di website</x-button>
        @if ($canManage)<x-button icon="plus" wire:click="create">Tambah materi</x-button>@endif
    </x-page-header>

    <x-card :padding="false">
        <x-table.toolbar :table="$table" />
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <x-table.th-sort :table="$table" column="title">Materi</x-table.th-sort>
                        <th>Kelompok</th>
                        <th>Semester</th>
                        <th>Visibilitas</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($materials as $material)
                        @php [$typeLabel, $typeIcon] = \App\Models\LearningMaterial::TYPES[$material->type] ?? ['Materi', 'file-text']; @endphp
                        <tr wire:key="m-{{ $material->id }}">
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="flex size-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-icon :name="$typeIcon" class="size-5" /></span>
                                    <span class="min-w-0">
                                        <span class="block font-semibold text-tinta">{{ $material->title }}</span>
                                        <span class="text-xs text-slate-500">{{ $typeLabel }}@if ($material->file_name) · {{ $material->file_name }}@endif @if ($material->video_url) · video @endif</span>
                                    </span>
                                </div>
                            </td>
                            <td>{{ $material->classGroup?->name }}</td>
                            <td>{{ $material->semester }}</td>
                            <td><x-badge :color="['publik' => 'emerald', 'wali' => 'sky', 'internal' => 'slate'][$material->visibility] ?? 'slate'">{{ ['publik' => 'Publik', 'wali' => 'Wali', 'internal' => 'Internal'][$material->visibility] ?? $material->visibility }}</x-badge></td>
                            <td class="text-right whitespace-nowrap">
                                @if ($material->file_path)<a href="{{ route('site.learning.file', $material) }}" target="_blank" class="btn-icon" title="Buka berkas"><x-icon name="eye" class="size-4" /></a>@endif
                                @if ($canManage)<button type="button" class="btn-icon" wire:click="edit({{ $material->id }})" title="Ubah"><x-icon name="pencil" class="size-4" /></button>@endif
                                @if ($canDelete)<button type="button" class="btn-icon hover:text-rose-600" wire:click="delete({{ $material->id }})" wire:confirm="Hapus materi ini?" title="Hapus"><x-icon name="trash-2" class="size-4" /></button>@endif
                            </td>
                        </tr>
                    @empty
                        <x-table.empty :table="$table" colspan="5" icon="book-open" title="Belum ada materi" text="Unggah ATP, modul ajar, RPP, atau tautan video pembelajaran." />
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-table.footer :rows="$materials" />
    </x-card>

    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah materi' : 'Tambah materi'" max-width="max-w-2xl">
        <form wire:submit="save" id="material-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Judul" wire:model="form.title" class="sm:col-span-2" required />
            <x-select label="Kelompok" wire:model="form.class_group_id" :options="$groups" />
            <x-select label="Semester" wire:model="form.semester" :options="['1' => 'Semester 1', '2' => 'Semester 2']" />
            <x-select label="Jenis" wire:model="form.type" :options="collect(\App\Models\LearningMaterial::TYPES)->map(fn ($t) => $t[0])" />
            <x-select label="Visibilitas" wire:model="form.visibility" :options="\App\Models\LearningMaterial::VISIBILITIES" hint="Bawaan Internal. Pilih Publik hanya untuk materi yang boleh dilihat umum." />
            <x-textarea label="Keterangan" wire:model="form.description" rows="2" class="sm:col-span-2" />
            <x-file-input label="Berkas (PDF, Word, PowerPoint, Excel, gambar — maks. 10 MB)" wire:model="file" :file="$file" class="sm:col-span-2" />
            <x-input label="Tautan video YouTube (opsional)" type="url" wire:model="form.video_url" placeholder="https://youtu.be/..." class="sm:col-span-2" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="material-form" wire:target="save,file">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
