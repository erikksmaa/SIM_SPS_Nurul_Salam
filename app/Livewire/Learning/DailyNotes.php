<?php

namespace App\Livewire\Learning;

use App\Livewire\Concerns\ScopesTeacherGroups;
use App\Livewire\Concerns\Toasts;
use App\Models\DailyNote;
use App\Models\Student;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Buku penghubung digital: suasana hati, makan, minum, istirahat, catatan guru, tanggapan wali */
#[Layout('components.layouts.app')]
#[Title('Buku Penghubung')]
class DailyNotes extends Component
{
    use ScopesTeacherGroups, Toasts;

    #[Url(as: 'kelompok')]
    public ?int $groupId = null;

    #[Url(as: 'tanggal')]
    public string $date = '';

    public array $notes = [];

    public string $bulkSupplies = '';

    public function mount(): void
    {
        $this->date = $this->date ?: today()->toDateString();
        $this->groupId ??= $this->accessibleGroups()->first()?->id;
        $this->load();
    }

    public function updatedGroupId(): void { $this->load(); }

    public function updatedDate(): void { $this->load(); }

    protected function load(): void
    {
        $this->notes = [];
        $students = Student::active()->where('class_group_id', $this->groupId)->orderBy('name')->get();
        $existing = DailyNote::where('date', $this->date)->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id');

        foreach ($students as $s) {
            $n = $existing[$s->id] ?? null;
            $this->notes[$s->id] = [
                'mood' => $n?->mood ?? '', 'meal' => $n?->meal ?? '', 'drink' => $n?->drink ?? '', 'rest' => $n?->rest ?? '',
                'health' => $n?->health ?? '', 'teacher_note' => $n?->teacher_note ?? '', 'supplies' => $n?->supplies ?? '',
            ];
        }
    }

    public function applySupplies(): void
    {
        foreach ($this->notes as $id => $n) {
            $this->notes[$id]['supplies'] = $this->bulkSupplies;
        }
    }

    public function save(): void
    {
        $this->ensureGroupAccess($this->groupId);
        $this->validate(['notes.*.teacher_note' => 'nullable|string|max:1000', 'notes.*.health' => 'nullable|string|max:100']);

        $allowed = Student::active()->where('class_group_id', $this->groupId)->pluck('id');
        $saved = 0;

        foreach ($this->notes as $studentId => $n) {
            if (! $allowed->contains($studentId) || collect($n)->filter()->isEmpty()) {
                continue;
            }
            DailyNote::updateOrCreate(['student_id' => $studentId, 'date' => $this->date],
                collect($n)->map(fn ($v) => $v === '' ? null : $v)->all() + ['teacher_id' => auth()->id()]);
            $saved++;
        }

        $this->toast("Buku penghubung {$saved} anak tersimpan dan dapat dibaca wali.");
    }

    public function render()
    {
        $students = Student::active()->where('class_group_id', $this->groupId)->orderBy('name')->get()->keyBy('id');

        return view('livewire.learning.daily-notes', [
            'groups' => $this->accessibleGroups(),
            'students' => $students,
            'replies' => DailyNote::where('date', $this->date)->whereIn('student_id', $students->keys())->whereNotNull('parent_reply')->get()->keyBy('student_id'),
        ]);
    }
}
