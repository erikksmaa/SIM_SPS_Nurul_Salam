<?php

namespace App\Livewire\Schedules;

use App\Livewire\Concerns\Toasts;
use App\Models\ClassGroup;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Jadwal harian mingguan per ruang/kelompok dengan deteksi bentrok ruang, kelompok, dan guru */
#[Layout('components.layouts.app')]
#[Title('Jadwal Harian')]
class Index extends Component
{
    use Toasts;

    /** ruang | kelompok | guru */
    #[Url(as: 'lihat')]
    public string $view = 'kelompok';

    #[Url(as: 'pilih')]
    public string $filter = '';

    public bool $showForm = false;

    public bool $showCopy = false;

    public ?int $editingId = null;

    public array $form = [];

    public array $copy = ['from' => 1, 'to' => []];

    public function mount(): void
    {
        $user = auth()->user();
        if ($user->isLimitedToTaughtGroups() && $this->filter === '') {
            $this->filter = (string) ($user->teachingGroups()->value('id') ?? '');
        }
    }

    public function updatedView(): void
    {
        $this->filter = '';
    }

    public function create(?int $day = null): void
    {
        Gate::authorize('jadwal.kelola');
        $this->resetValidation();
        $this->editingId = null;
        $group = $this->view === 'kelompok' && $this->filter ? ClassGroup::find($this->filter) : null;
        $this->form = [
            'day_of_week' => $day ?? 1,
            'start_time' => '07:30',
            'end_time' => '08:00',
            'title' => '',
            'class_group_id' => $group?->id,
            'room' => $this->view === 'ruang' ? $this->filter : ($group?->room ?? ''),
            'teacher_id' => $group?->homeroom_teacher_id,
            'note' => '',
        ];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('jadwal.kelola');
        $this->resetValidation();
        $schedule = Schedule::findOrFail($id);
        $this->editingId = $schedule->id;
        $this->form = $schedule->only(['day_of_week', 'title', 'class_group_id', 'room', 'teacher_id', 'note']) + [
            'start_time' => substr($schedule->start_time, 0, 5),
            'end_time' => substr($schedule->end_time, 0, 5),
        ];
        $this->showForm = true;
    }

    /** Saat memilih kelompok, ruang & guru utama terisi otomatis */
    public function updatedFormClassGroupId($value): void
    {
        $group = $value ? ClassGroup::find($value) : null;
        if ($group) {
            $this->form['room'] = $this->form['room'] ?: (string) $group->room;
            $this->form['teacher_id'] = $this->form['teacher_id'] ?: $group->homeroom_teacher_id;
        }
    }

    public function save(): void
    {
        Gate::authorize('jadwal.kelola');
        $data = $this->validate([
            'form.day_of_week' => 'required|integer|between:1,6',
            'form.start_time' => 'required|date_format:H:i',
            'form.end_time' => 'required|date_format:H:i|after:form.start_time',
            'form.title' => 'required|string|max:255',
            'form.class_group_id' => 'nullable|exists:class_groups,id',
            'form.room' => 'required|string|max:60',
            'form.teacher_id' => 'nullable|exists:users,id',
            'form.note' => 'nullable|string|max:255',
        ], [], ['form.title' => 'kegiatan', 'form.room' => 'ruang', 'form.end_time' => 'jam selesai', 'form.start_time' => 'jam mulai'])['form'];

        $data['class_group_id'] = $data['class_group_id'] ?: null;
        $data['teacher_id'] = $data['teacher_id'] ?: null;

        $conflicts = Schedule::conflictsFor($data + ['id' => $this->editingId]);
        if ($conflicts->isNotEmpty()) {
            $this->addError('form.start_time', 'Bentrok dengan: '.$this->describe($conflicts));

            return;
        }

        $this->editingId
            ? Schedule::findOrFail($this->editingId)->update($data)
            : Schedule::create($data);

        $this->showForm = false;
        $this->toast('Jadwal disimpan.');
    }

    public function delete(int $id): void
    {
        Gate::authorize('jadwal.kelola');
        Schedule::findOrFail($id)->delete();
        $this->showForm = false;
        $this->toast('Jadwal dihapus.');
    }

    public function openCopy(): void
    {
        Gate::authorize('jadwal.kelola');
        $this->copy = ['from' => 1, 'to' => []];
        $this->showCopy = true;
    }

    /** Salin jadwal satu hari ke hari lain; slot yang bentrok dilewati */
    public function copyDay(): void
    {
        Gate::authorize('jadwal.kelola');
        $this->validate(['copy.from' => 'required|integer|between:1,6', 'copy.to' => 'required|array|min:1', 'copy.to.*' => 'integer|between:1,6'], [], ['copy.to' => 'hari tujuan']);

        $source = $this->scopedQuery()->where('day_of_week', $this->copy['from'])->get();
        $created = 0;
        $skipped = 0;

        foreach ($this->copy['to'] as $day) {
            if ((int) $day === (int) $this->copy['from']) {
                continue;
            }
            foreach ($source as $item) {
                $slot = $item->only(['title', 'class_group_id', 'room', 'teacher_id', 'note', 'start_time', 'end_time']) + ['day_of_week' => (int) $day];
                if (Schedule::conflictsFor($slot)->isNotEmpty()) {
                    $skipped++;

                    continue;
                }
                Schedule::create($slot);
                $created++;
            }
        }

        $this->showCopy = false;
        $this->toast($created.' jadwal disalin'.($skipped ? ", {$skipped} dilewati karena bentrok" : '').'.', $skipped ? 'warning' : 'success');
    }

    protected function scopedQuery()
    {
        return Schedule::query()
            ->when($this->filter !== '', fn ($q) => match ($this->view) {
                'ruang' => $q->where('room', $this->filter),
                'guru' => $q->where('teacher_id', $this->filter),
                default => $q->where('class_group_id', $this->filter),
            });
    }

    protected function describe(Collection $conflicts): string
    {
        return $conflicts->map(fn ($c) => $c['schedule']->title.' '.Schedule::DAYS[$c['schedule']->day_of_week].' '.$c['schedule']->time_range.' ('.implode(', ', $c['reasons']).')')->implode('; ');
    }

    public function render()
    {
        $user = auth()->user();
        $groups = $user->isLimitedToTaughtGroups() ? $user->teachingGroups()->orderBy('age_min')->get() : ClassGroup::where('is_active', true)->orderBy('age_min')->get();

        $all = Schedule::with(['classGroup', 'teacher'])->orderBy('start_time')->get();

        // Tandai setiap jadwal yang bentrok dengan jadwal lain
        $conflictIds = collect();
        foreach ($all->groupBy('day_of_week') as $daily) {
            $daily = $daily->values();
            foreach ($daily as $i => $a) {
                foreach ($daily->slice($i + 1) as $b) {
                    $overlap = $a->start_time < $b->end_time && $b->start_time < $a->end_time;
                    $shared = mb_strtolower($a->room) === mb_strtolower($b->room)
                        || ($a->class_group_id && $a->class_group_id === $b->class_group_id)
                        || ($a->teacher_id && $a->teacher_id === $b->teacher_id);
                    if ($overlap && $shared) {
                        $conflictIds->push($a->id, $b->id);
                    }
                }
            }
        }

        $visible = $this->filter === '' ? $all : $all->filter(fn ($s) => match ($this->view) {
            'ruang' => $s->room === $this->filter,
            'guru' => (string) $s->teacher_id === $this->filter,
            default => (string) $s->class_group_id === $this->filter,
        });

        if ($user->isLimitedToTaughtGroups()) {
            $visible = $visible->filter(fn ($s) => $groups->contains('id', $s->class_group_id) || $s->teacher_id === $user->id);
        }

        $rooms = $all->pluck('room')->merge(ClassGroup::whereNotNull('room')->pluck('room'))->filter()->unique()->sort()->values();

        return view('livewire.schedules.index', [
            'byDay' => $visible->groupBy('day_of_week'),
            'conflictIds' => $conflictIds->unique(),
            'groups' => $groups->pluck('name', 'id'),
            'rooms' => $rooms->mapWithKeys(fn ($r) => [$r => $r]),
            'teachers' => User::role(['guru', 'kepsek'])->where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'previewConflicts' => $this->showForm && ! empty($this->form['room']) && ! empty($this->form['start_time']) && ! empty($this->form['end_time']) && $this->form['start_time'] < $this->form['end_time']
                ? Schedule::conflictsFor([
                    'id' => $this->editingId,
                    'day_of_week' => (int) $this->form['day_of_week'],
                    'start_time' => $this->form['start_time'],
                    'end_time' => $this->form['end_time'],
                    'room' => $this->form['room'],
                    'class_group_id' => $this->form['class_group_id'] ?? null,
                    'teacher_id' => $this->form['teacher_id'] ?? null,
                ])
                : collect(),
            'canManage' => $user->can('jadwal.kelola'),
        ]);
    }
}
