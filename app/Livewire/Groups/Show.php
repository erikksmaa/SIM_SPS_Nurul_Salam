<?php

namespace App\Livewire\Groups;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentGroupHistory;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Anggota kelompok: penempatan, pemindahan, kenaikan kelompok, dan kelulusan massal */
#[Layout('components.layouts.app')]
class Show extends Component
{
    use Toasts;
    use WithDataTable;

    public ClassGroup $group;

    public array $selected = [];

    public bool $showAdd = false;

    public array $toAdd = [];

    public string $addSearch = '';

    public ?int $targetGroup = null;

    public function mount(ClassGroup $group): void
    {
        $user = auth()->user();
        abort_if($user->isLimitedToTaughtGroups() && ! $group->isTaughtBy($user), 403);
        $this->group = $group;
    }

    public function addStudents(): void
    {
        Gate::authorize('kelompok.kelola');
        $this->validate(['toAdd' => 'required|array|min:1'], [], ['toAdd' => 'anak']);

        $free = $this->group->capacity - $this->group->students()->count();
        if (count($this->toAdd) > $free) {
            $this->addError('toAdd', "Kapasitas tersisa {$free} anak.");

            return;
        }

        $this->place($this->toAdd, $this->group->id, 'Penempatan kelompok');
        $this->reset(['toAdd', 'showAdd', 'addSearch']);
        $this->toast('Anak ditempatkan ke '.$this->group->name.'.');
    }

    /** Pindah / naik kelompok untuk anak terpilih */
    public function moveSelected(): void
    {
        Gate::authorize('kelompok.kelola');
        $this->validate(['selected' => 'required|array|min:1', 'targetGroup' => 'required|exists:class_groups,id'], [], ['targetGroup' => 'kelompok tujuan']);
        abort_if($this->targetGroup === $this->group->id, 422);

        $target = ClassGroup::find($this->targetGroup);
        $this->place($this->selected, $target->id, 'Pindah/naik dari '.$this->group->name);
        $this->toast(count($this->selected).' anak dipindahkan ke '.$target->name.'.');
        $this->reset(['selected', 'targetGroup']);
    }

    public function graduateSelected(): void
    {
        Gate::authorize('kelompok.kelola');
        $this->validate(['selected' => 'required|array|min:1']);

        DB::transaction(function () {
            Student::whereIn('id', $this->selected)->update(['status' => 'lulus', 'left_at' => today(), 'left_reason' => 'Lulus dari '.$this->group->name]);
            StudentGroupHistory::whereIn('student_id', $this->selected)->whereNull('ended_at')->update(['ended_at' => today(), 'note' => 'Lulus']);
        });

        $this->toast(count($this->selected).' anak dinyatakan lulus.');
        $this->reset('selected');
    }

    protected function place(array $studentIds, int $groupId, string $note): void
    {
        DB::transaction(function () use ($studentIds, $groupId, $note) {
            StudentGroupHistory::whereIn('student_id', $studentIds)->whereNull('ended_at')->update(['ended_at' => today()]);
            foreach ($studentIds as $id) {
                StudentGroupHistory::create(['student_id' => $id, 'class_group_id' => $groupId, 'academic_year_id' => AcademicYear::current()?->id, 'started_at' => today(), 'note' => $note]);
            }
            Student::whereIn('id', $studentIds)->update(['class_group_id' => $groupId]);
        });
    }

    protected function baseQuery(): Builder
    {
        return Student::where('class_group_id', $this->group->id)->where('status', 'aktif');
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['name', 'nickname', 'nis'], 'Nama / NIS...'),
            Filter::select('jk', 'Jenis kelamin', ['L' => 'Laki-laki', 'P' => 'Perempuan'], 'gender'),
            Filter::boolean('alergi', 'Punya alergi', fn (Builder $q) => $q->whereNotNull('allergies')->where('allergies', '!=', '')),
        ];
    }

    protected function sortable(): array
    {
        return ['name' => 'Nama', 'nis' => 'NIS', 'usia' => 'Usia'];
    }

    protected function defaultSort(): array
    {
        return ['name', 'asc'];
    }

    public function render()
    {
        $this->group->load(['homeroomTeacher', 'assistantTeacher']);

        return view('livewire.groups.show', [
            'students' => $this->rows(),
            'memberCount' => $this->group->students()->count(),
            'candidates' => $this->showAdd
                ? Student::active()->where(fn ($q) => $q->whereNull('class_group_id')->orWhere('class_group_id', '!=', $this->group->id))
                    ->with('classGroup')->search($this->addSearch)->orderByRaw('class_group_id is not null')->orderBy('name')->limit(50)->get()
                : collect(),
            'otherGroups' => ClassGroup::where('is_active', true)->whereKeyNot($this->group->id)->pluck('name', 'id'),
        ])->title($this->group->name);
    }
}
