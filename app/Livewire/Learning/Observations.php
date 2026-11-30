<?php

namespace App\Livewire\Learning;

use App\Livewire\Concerns\ScopesTeacherGroups;
use App\Livewire\Concerns\Toasts;
use App\Models\AcademicYear;
use App\Models\DevelopmentAspect;
use App\Models\DevelopmentIndicator;
use App\Models\Observation;
use App\Models\Student;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Observasi perkembangan: catatan anekdot, checklist, hasil karya.
 * Dibandingkan dengan capaian anak itu sendiri — tidak ada peringkat antaranak.
 */
#[Layout('components.layouts.app')]
#[Title('Observasi Perkembangan')]
class Observations extends Component
{
    use ScopesTeacherGroups, Toasts, WithFileUploads, WithPagination;

    #[Url(as: 'kelompok')]
    public ?int $groupId = null;

    #[Url(as: 'aspek', except: '')]
    public string $aspect = '';

    #[Url(as: 'anak', except: '')]
    public string $student = '';

    public bool $showForm = false;

    public array $form = [];

    public $photo;

    public function mount(): void
    {
        $this->groupId ??= $this->accessibleGroups()->first()?->id;
    }

    public function updated($prop): void
    {
        if (in_array($prop, ['groupId', 'aspect', 'student'])) {
            $this->resetPage();
        }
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
            'photo' => 'nullable|image|max:4096',
        ], [], ['form.student_ids' => 'anak', 'form.note' => 'catatan observasi'])['form'];

        $allowed = Student::active()->where('class_group_id', $this->groupId)->pluck('id');
        $ids = collect($data['student_ids'])->intersect($allowed);
        $photo = $this->photo?->store('observations', 'public');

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

    public function render()
    {
        $groups = $this->accessibleGroups();
        $students = Student::active()->where('class_group_id', $this->groupId)->orderBy('name')->get();

        return view('livewire.learning.observations', [
            'groups' => $groups,
            'students' => $students,
            'aspects' => DevelopmentAspect::ordered(),
            'indicators' => DevelopmentIndicator::where('is_active', true)
                ->where('development_aspect_id', $this->form['development_aspect_id'] ?? null)->get(),
            'observations' => Observation::with(['student', 'aspect', 'indicator', 'recorder'])
                ->whereIn('student_id', $students->pluck('id'))
                ->when($this->aspect, fn ($q) => $q->where('development_aspect_id', $this->aspect))
                ->when($this->student, fn ($q) => $q->where('student_id', $this->student))
                ->latest('observed_at')->latest()->paginate(15),
            // Kelengkapan: berapa aspek yang sudah diobservasi per anak semester ini
            'coverage' => Observation::whereIn('student_id', $students->pluck('id'))
                ->where('academic_year_id', AcademicYear::current()?->id)
                ->selectRaw('student_id, count(distinct development_aspect_id) as aspects')->groupBy('student_id')->pluck('aspects', 'student_id'),
            'canWrite' => $this->canWrite(),
        ]);
    }
}
