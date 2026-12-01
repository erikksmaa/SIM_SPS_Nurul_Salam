<?php

namespace App\Livewire\Learning;

use App\Livewire\Concerns\ScopesTeacherGroups;
use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\AcademicYear;
use App\Models\DevelopmentAspect;
use App\Models\DevelopmentIndicator;
use App\Models\Observation;
use App\Models\Student;
use App\Services\MediaService;
use App\Support\Table\Filter;
use App\Support\UploadPreview;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Observasi perkembangan: catatan anekdot, checklist, hasil karya.
 * Dibandingkan dengan capaian anak itu sendiri — tidak ada peringkat antaranak.
 */
#[Layout('components.layouts.app')]
#[Title('Observasi Perkembangan')]
class Observations extends Component
{
    use ScopesTeacherGroups, Toasts, WithDataTable, WithFileUploads;

    #[Url(as: 'kelompok')]
    public ?int $groupId = null;

    public bool $showForm = false;

    public array $form = [];

    public $photo;

    public function mount(): void
    {
        $this->groupId ??= $this->accessibleGroups()->first()?->id;
    }

    /** Ganti kelompok: filter anak dari kelompok lama tidak berlaku lagi. */
    public function updatedGroupId(): void
    {
        $this->filter['anak'] = '';
        $this->resetPage();
    }

    /** Kelompok dari URL hanya dipakai bila boleh diakses (guru: kelompok yang diampu). */
    protected function activeGroupId(): ?int
    {
        $groups = $this->accessibleGroups();

        return $groups->contains('id', $this->groupId) ? $this->groupId : $groups->first()?->id;
    }

    protected function baseQuery(): Builder
    {
        return Observation::with(['student', 'aspect', 'indicator', 'recorder'])
            ->whereIn('student_id', Student::active()->where('class_group_id', $this->activeGroupId())->select('id'));
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['note'], 'Cari isi catatan...'),
            Filter::relation('aspek', 'Aspek', 'development_aspect_id', fn () => DevelopmentAspect::ordered()->pluck('name', 'id')),
            Filter::relation('anak', 'Anak', 'student_id', fn () => Student::active()->where('class_group_id', $this->activeGroupId())->orderBy('name')->pluck('name', 'id')),
            Filter::select('capaian', 'Capaian', collect(Observation::LEVELS)->map(fn ($level, $code) => $code.' · '.$level[0]), 'level'),
            Filter::select('jenis', 'Jenis', Observation::TYPES, 'type'),
            Filter::dateRange('tanggal', 'Tanggal observasi', 'observed_at'),
            Filter::boolean('portofolio', 'Masuk portofolio', fn (Builder $q) => $q->where('in_portfolio', true)),
            Filter::boolean('foto', 'Ada foto', fn (Builder $q) => $q->whereNotNull('photo')),
        ];
    }

    protected function sortable(): array
    {
        return ['observed_at' => 'Tanggal observasi', 'created_at' => 'Waktu dicatat'];
    }

    protected function defaultSort(): array
    {
        return ['observed_at', 'desc'];
    }

    public function create(?int $studentId = null): void
    {
        abort_unless($this->canWrite(), 403);
        $this->resetValidation();
        $this->photo = null;
        $this->form = ['student_ids' => $studentId ? [$studentId] : [], 'development_aspect_id' => DevelopmentAspect::orderBy('sort')->value('id'),
            'development_indicator_id' => '', 'observed_at' => today()->toDateString(), 'type' => 'anekdot', 'level' => 'BSH', 'note' => '', 'in_portfolio' => false];
        $this->showForm = true;
    }

    public function save(): void
    {
        abort_unless($this->canWrite(), 403);
        $this->ensureGroupAccess($this->groupId);

        $data = $this->validate([
            'form.student_ids' => 'required|array|min:1',
            'form.student_ids.*' => 'integer',
            'form.development_aspect_id' => 'required|exists:development_aspects,id',
            'form.development_indicator_id' => 'nullable|exists:development_indicators,id',
            'form.observed_at' => 'required|date|before_or_equal:today',
            'form.type' => 'required|in:'.implode(',', array_keys(Observation::TYPES)),
            'form.level' => 'required|in:'.implode(',', array_keys(Observation::LEVELS)),
            'form.note' => 'required|string|max:2000',
            'form.in_portfolio' => 'boolean',
            'photo' => ['nullable', 'image', 'mimes:'.UploadPreview::BROWSER_IMAGE_MIMES, 'max:4096', MediaService::rule()],
        ], [], ['form.student_ids' => 'anak', 'form.note' => 'catatan observasi'])['form'];

        $allowed = Student::active()->where('class_group_id', $this->groupId)->pluck('id');
        $ids = collect($data['student_ids'])->intersect($allowed);
        $photo = $this->photo ? app(MediaService::class)->store($this->photo, 'observations', 'public', 'photo', 'photo') : null;

        foreach ($ids as $studentId) {
            Observation::create([
                'student_id' => $studentId,
                'development_aspect_id' => $data['development_aspect_id'],
                'development_indicator_id' => $data['development_indicator_id'] ?: null,
                'academic_year_id' => AcademicYear::current()?->id,
                'observed_at' => $data['observed_at'],
                'type' => $data['type'],
                'level' => $data['level'],
                'note' => $data['note'],
                'photo' => $photo,
                'in_portfolio' => $data['in_portfolio'],
                'recorded_by' => auth()->id(),
            ]);
        }

        $this->showForm = false;
        $this->toast($ids->count().' observasi dicatat.');
    }

    public function delete(int $id): void
    {
        abort_unless($this->canWrite(), 403);
        Observation::where('recorded_by', auth()->id())->findOrFail($id)->delete();
        $this->toast('Observasi dihapus.');
    }

    protected function writePermission(): string
    {
        return 'observasi.kelola';
    }

    public function render()
    {
        $groups = $this->accessibleGroups();
        $this->groupId = $this->activeGroupId();
        $students = Student::active()->where('class_group_id', $this->groupId)->orderBy('name')->get();

        return view('livewire.learning.observations', [
            'groups' => $groups,
            'students' => $students,
            'aspects' => DevelopmentAspect::ordered(),
            'indicators' => DevelopmentIndicator::where('is_active', true)
                ->where('development_aspect_id', $this->form['development_aspect_id'] ?? null)->get(),
            'observations' => $this->rows(),
            // Kelengkapan: berapa aspek yang sudah diobservasi per anak semester ini
            'coverage' => Observation::whereIn('student_id', $students->pluck('id'))
                ->where('academic_year_id', AcademicYear::current()?->id)
                ->selectRaw('student_id, count(distinct development_aspect_id) as aspects')->groupBy('student_id')->pluck('aspects', 'student_id'),
            'canWrite' => $this->canWrite(),
        ]);
    }
}
