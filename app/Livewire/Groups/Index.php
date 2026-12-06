<?php

namespace App\Livewire\Groups;

use App\Livewire\Concerns\Toasts;
use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Kelompok Belajar')]
class Index extends Component
{
    use Toasts;

    public bool $showForm = false;

    public ?int $editingId = null;

    public array $form = [];

    public function create(): void
    {
        Gate::authorize('kelompok.kelola');
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['name' => '', 'program' => 'TK', 'age_min' => 4, 'age_max' => 5, 'capacity' => 15, 'room' => '', 'public_description' => '', 'color' => 'emerald', 'homeroom_teacher_id' => '', 'assistant_teacher_id' => '', 'is_active' => true];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('kelompok.kelola');
        $this->resetValidation();
        $group = ClassGroup::findOrFail($id);
        $this->editingId = $id;
        $this->form = $group->only(['name', 'program', 'age_min', 'age_max', 'capacity', 'room', 'public_description', 'color', 'homeroom_teacher_id', 'assistant_teacher_id', 'is_active']);
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('kelompok.kelola');
        $data = $this->validate([
            'form.name' => 'required|string|max:60',
            'form.program' => 'required|string|max:60',
            'form.age_min' => 'nullable|integer|min:1|max:8',
            'form.age_max' => 'nullable|integer|gte:form.age_min|max:8',
            'form.capacity' => 'required|integer|min:1|max:60',
            'form.room' => 'nullable|string|max:60',
            'form.public_description' => 'nullable|string|max:300',
            'form.color' => 'required|string',
            'form.homeroom_teacher_id' => 'nullable|exists:users,id',
            'form.assistant_teacher_id' => 'nullable|different:form.homeroom_teacher_id|exists:users,id',
            'form.is_active' => 'boolean',
        ], [], ['form.assistant_teacher_id' => 'guru pendamping', 'form.public_description' => 'deskripsi website'])['form'];

        $data = collect($data)->map(fn ($v) => $v === '' ? null : $v)->all();
        $data['academic_year_id'] = AcademicYear::current()?->id;

        ClassGroup::updateOrCreate(['id' => $this->editingId], $data);
        $this->showForm = false;
        $this->toast('Kelompok disimpan.');
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.groups.index', [
            'groups' => ClassGroup::with(['homeroomTeacher', 'assistantTeacher'])->withCount('students')
                ->when($user->isLimitedToTaughtGroups(), fn ($q) => $q->where(fn ($q) => $q->where('homeroom_teacher_id', $user->id)->orWhere('assistant_teacher_id', $user->id)))
                ->orderByDesc('is_active')->orderBy('age_min')->get(),
            'teachers' => User::role(['guru', 'kepsek'])->where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'unassigned' => Student::active()->whereNull('class_group_id')->count(),
        ]);
    }
}
