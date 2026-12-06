<?php

namespace App\Livewire\Learning;

use App\Livewire\Concerns\ScopesTeacherGroups;
use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\AcademicYear;
use App\Models\LearningMaterial;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Materi pembelajaran per kelas (ATP, modul ajar, RPP, media, video) dengan visibilitas
 * publik (website) / wali (portal orang tua) / internal. Guru hanya mengelola kelompok yang diampu.
 */
#[Layout('components.layouts.app')]
#[Title('Materi Pembelajaran')]
class Materials extends Component
{
    use ScopesTeacherGroups, Toasts, WithDataTable, WithFileUploads;

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array{class_group_id: int|string, semester: int|string, type: string, title: string, description: string, video_url: string, visibility: string, sort: int|string} */
    public array $form = [];

    public $file;

    protected function writePermission(): string
    {
        return 'materi_ajar.kelola';
    }

    public function create(): void
    {
        Gate::authorize('materi_ajar.kelola');
        $this->resetValidation();
        [$this->editingId, $this->file] = [null, null];
        $this->form = ['class_group_id' => (int) $this->filterValue('kelompok') ?: $this->accessibleGroups()->first()?->id, 'semester' => AcademicYear::current()?->semester ?? 1,
            'type' => 'modul', 'title' => '', 'description' => '', 'video_url' => '', 'visibility' => 'internal', 'sort' => 0];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('materi_ajar.kelola');
        $this->resetValidation();
        $material = $this->baseQuery()->findOrFail($id);
        [$this->editingId, $this->file] = [$id, null];
        $this->form = $material->only(['class_group_id', 'semester', 'type', 'title', 'visibility', 'sort'])
            + ['description' => (string) $material->description, 'video_url' => (string) $material->video_url];
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('materi_ajar.kelola');
        $data = $this->validate([
            'form.class_group_id' => ['required', 'integer', Rule::in($this->accessibleGroups()->pluck('id'))],
            'form.semester' => 'required|integer|in:1,2',
            'form.type' => ['required', Rule::in(array_keys(LearningMaterial::TYPES))],
            'form.title' => 'required|string|max:200',
            'form.description' => 'nullable|string|max:1000',
            'form.video_url' => ['nullable', 'url:http,https', 'max:255', 'regex:/(youtube\.com|youtu\.be)/'],
            'form.visibility' => ['required', Rule::in(array_keys(LearningMaterial::VISIBILITIES))],
            'form.sort' => 'required|integer|min:0|max:9999',
            'file' => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png|max:10240',
        ], ['form.video_url.regex' => 'Hanya tautan YouTube yang didukung.'], ['form.class_group_id' => 'kelompok', 'form.title' => 'judul', 'form.video_url' => 'tautan video', 'file' => 'berkas'])['form'];

        $data['description'] = $data['description'] ?: null;
        $data['video_url'] = $data['video_url'] ?: null;
        $previous = $this->editingId ? $this->baseQuery()->findOrFail($this->editingId) : null;
        if ($this->file) {
            $data['file_path'] = $this->file->store('learning-materials', 'local');
            $data['file_name'] = $this->file->getClientOriginalName();
        }

        LearningMaterial::updateOrCreate(['id' => $this->editingId], $data + ['academic_year_id' => AcademicYear::current()?->id, 'created_by' => $previous?->created_by ?? auth()->id()]);
        if ($this->file && $previous?->file_path) {
            Storage::disk('local')->delete($previous->file_path);
        }

        $this->showForm = false;
        $this->toast('Materi disimpan.');
    }

    public function delete(int $id): void
    {
        Gate::authorize('materi_ajar.hapus');
        $material = $this->baseQuery()->findOrFail($id);
        $material->delete();
        if ($material->file_path) {
            Storage::disk('local')->delete($material->file_path);
        }
        $this->toast('Materi dihapus.');
    }

    /** Hanya materi di kelompok yang boleh diakses (guru: kelompok yang diampu). */
    protected function baseQuery(): Builder
    {
        return LearningMaterial::with('classGroup')->whereIn('class_group_id', $this->accessibleGroups()->pluck('id'));
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['title', 'description'], 'Cari judul materi...'),
            Filter::relation('kelompok', 'Kelompok', 'class_group_id', fn () => $this->accessibleGroups()->pluck('name', 'id')),
            Filter::select('semester', 'Semester', ['1' => 'Semester 1', '2' => 'Semester 2']),
            Filter::select('jenis', 'Jenis', collect(LearningMaterial::TYPES)->map(fn ($t) => $t[0]), 'type'),
            Filter::select('visibilitas', 'Visibilitas', LearningMaterial::VISIBILITIES, 'visibility'),
        ];
    }

    protected function sortable(): array
    {
        return ['created_at' => 'Terbaru', 'title' => 'Judul', 'sort' => 'Urutan'];
    }

    public function render()
    {
        return view('livewire.learning.materials', [
            'materials' => $this->rows(),
            'groups' => $this->accessibleGroups()->pluck('name', 'id'),
            'canManage' => auth()->user()->can('materi_ajar.kelola'),
            'canDelete' => auth()->user()->can('materi_ajar.hapus'),
        ]);
    }
}
