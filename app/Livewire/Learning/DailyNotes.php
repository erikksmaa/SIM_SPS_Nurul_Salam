<?php

namespace App\Livewire\Learning;

use App\Livewire\Concerns\ScopesTeacherGroups;
use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\DailyNote;
use App\Models\Student;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Buku penghubung digital: suasana hati, makan, minum, istirahat, catatan guru, tanggapan wali */
#[Layout('components.layouts.app')]
#[Title('Buku Penghubung')]
class DailyNotes extends Component
{
    use ScopesTeacherGroups, Toasts, WithDataTable;

    #[Url(as: 'kelompok')]
    public ?int $groupId = null;

    #[Url(as: 'tanggal')]
    public string $date = '';

    public array $notes = [];

    public string $bulkSupplies = '';

    public function mount(): void
    {
        $this->date = $this->validDate($this->date);
        $this->groupId = $this->activeGroupId();
        $this->load();
    }

    public function updatedGroupId(): void
    {
        $this->groupId = $this->activeGroupId();
        $this->load();
    }

    /** Kelompok dari URL hanya dipakai bila boleh diakses (guru: kelompok yang diampu). */
    protected function activeGroupId(): ?int
    {
        $groups = $this->accessibleGroups();

        return $groups->contains('id', $this->groupId) ? $this->groupId : $groups->first()?->id;
    }

    /** Lembar isian satu kelompok: filter hanya menyaring tampilan, isian anak lain tetap tersimpan. */
    protected function baseQuery(): Builder
    {
        return Student::active()->where('class_group_id', $this->activeGroupId());
    }

    protected function notesOfDay(): Builder
    {
        return DailyNote::where('date', $this->date);
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['name', 'nickname'], 'Cari nama anak...'),
            Filter::select('isian', 'Isian hari ini', ['sudah' => 'Sudah diisi', 'belum' => 'Belum diisi'], fn (Builder $q, string $state) => $state === 'sudah'
                ? $q->whereIn('students.id', $this->notesOfDay()->select('student_id'))
                : $q->whereNotIn('students.id', $this->notesOfDay()->select('student_id'))),
            Filter::select('suasana', 'Suasana hati', DailyNote::MOODS,
                fn (Builder $q, string $mood) => $q->whereIn('students.id', $this->notesOfDay()->where('mood', $mood)->select('student_id'))),
            Filter::boolean('balasan', 'Ada tanggapan wali', fn (Builder $q) => $q->whereIn('students.id', $this->notesOfDay()->whereNotNull('parent_reply')->select('student_id'))),
        ];
    }

    protected function sortable(): array
    {
        return ['name' => 'Nama'];
    }

    protected function defaultSort(): array
    {
        return ['name', 'asc'];
    }

    public function updatedDate(): void
    {
        $this->date = $this->validDate($this->date);
        $this->load();
    }

    /** Tanggal dari URL/isian: harus format Y-m-d yang valid dan tidak di masa depan; selain itu hari ini. */
    protected function validDate(string $value): string
    {
        $valid = preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1
            && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4))
            && $value <= today()->toDateString();

        return $valid ? $value : today()->toDateString();
    }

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

    protected function writePermission(): string
    {
        return 'buku_penghubung.kelola';
    }

    public function render()
    {
        $students = $this->tableQuery()->get()->keyBy('id');

        return view('livewire.learning.daily-notes', [
            'groups' => $this->accessibleGroups(),
            'students' => $students,
            'replies' => DailyNote::where('date', $this->date)->whereIn('student_id', $students->keys())->whereNotNull('parent_reply')->get()->keyBy('student_id'),
        ]);
    }
}
