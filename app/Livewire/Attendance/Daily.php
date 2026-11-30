<?php

namespace App\Livewire\Attendance;

use App\Livewire\Concerns\Toasts;
use App\Models\Attendance;
use App\Models\ClassGroup;
use App\Models\StudentLeaveRequest;
use App\Support\Notifier;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Presensi harian per kelompok: Hadir / Sakit / Izin / Alpa, jam datang & pulang,
 * tombol "Tandai semua hadir", dan koreksi dengan alasan.
 */
#[Layout('components.layouts.app')]
#[Title('Presensi Harian')]
class Daily extends Component
{
    use Toasts;

    #[Url(as: 'kelompok')]
    public ?int $groupId = null;

    #[Url(as: 'tanggal')]
    public string $date = '';

    /** [student_id => ['status' => 'H', 'check_in' => '07:30', 'check_out' => '', 'note' => '']] */
    public array $rows = [];

    public bool $alreadySaved = false;

    public string $correctionReason = '';

    public function mount(): void
    {
        $this->date = $this->date ?: today()->toDateString();
        $groups = $this->groups();
        if (! $this->groupId || ! $groups->contains('id', $this->groupId)) {
            $this->groupId = $groups->first()?->id;
        }
        $this->loadRows();
    }

    protected function groups()
    {
        return auth()->user()->teachingGroups()->orderBy('age_min')->get();
    }

    public function updatedGroupId(): void
    {
        $this->loadRows();
    }

    public function updatedDate(): void
    {
        $this->loadRows();
    }

    protected function loadRows(): void
    {
        $this->rows = [];
        $this->correctionReason = '';
        $group = $this->group();

        if (! $group) {
            return;
        }

        $existing = Attendance::where('date', $this->date)->whereIn('student_id', $group->students()->pluck('id'))->get()->keyBy('student_id');
        $this->alreadySaved = $existing->isNotEmpty();

        // Izin/sakit yang sudah disetujui otomatis terisi
        $approvedLeaves = StudentLeaveRequest::where('status', 'approved')
            ->whereDate('start_date', '<=', $this->date)->whereDate('end_date', '>=', $this->date)
            ->pluck('type', 'student_id');

        foreach ($group->students()->orderBy('name')->get() as $student) {
            $a = $existing[$student->id] ?? null;
            $this->rows[$student->id] = [
                'status' => $a?->status ?? ($approvedLeaves[$student->id] ?? ''),
                'check_in' => $a?->check_in ? substr($a->check_in, 0, 5) : '',
                'check_out' => $a?->check_out ? substr($a->check_out, 0, 5) : '',
                'note' => $a?->note ?? (isset($approvedLeaves[$student->id]) ? 'Pengajuan wali disetujui' : ''),
            ];
        }
    }

    protected function group(): ?ClassGroup
    {
        $group = $this->groupId ? ClassGroup::find($this->groupId) : null;

        return $group && $group->isTaughtBy(auth()->user()) ? $group : null;
    }

    public function markAllPresent(): void
    {
        $now = now()->format('H:i');
        foreach ($this->rows as $id => $row) {
            if (! in_array($row['status'], ['S', 'I'], true)) {
                $this->rows[$id]['status'] = 'H';
                $this->rows[$id]['check_in'] = $row['check_in'] ?: ($this->date === today()->toDateString() ? $now : '07:30');
            }
        }
    }

    public function setStatus(int $studentId, string $status): void
    {
        if (isset($this->rows[$studentId]) && array_key_exists($status, Attendance::STATUSES)) {
            $this->rows[$studentId]['status'] = $status;
            if ($status === 'H' && ! $this->rows[$studentId]['check_in']) {
                $this->rows[$studentId]['check_in'] = now()->format('H:i');
            }
        }
    }

    public function save(): void
    {
        $group = $this->group();
        abort_unless($group, 403);

        $this->validate([
            'date' => 'required|date|before_or_equal:today',
            'rows.*.status' => 'required|in:H,S,I,A',
            'rows.*.check_in' => 'nullable|date_format:H:i',
            'rows.*.check_out' => 'nullable|date_format:H:i',
            'correctionReason' => $this->alreadySaved ? 'required|string|min:5|max:255' : 'nullable',
        ], ['rows.*.status.required' => 'Status semua anak wajib diisi.'], ['correctionReason' => 'alasan koreksi']);

        $lateAfter = setting('late_after', '07:45');
        $absent = [];

        foreach ($this->rows as $studentId => $row) {
            $attendance = Attendance::firstOrNew(['student_id' => $studentId, 'date' => $this->date]);
            $changed = $attendance->exists && $attendance->status !== $row['status'];

            $attendance->fill([
                'class_group_id' => $group->id,
                'status' => $row['status'],
                'check_in' => $row['status'] === 'H' ? ($row['check_in'] ?: null) : null,
                'check_out' => $row['status'] === 'H' ? ($row['check_out'] ?: null) : null,
                'is_late' => $row['status'] === 'H' && $row['check_in'] && $row['check_in'] > $lateAfter,
                'note' => $row['note'] ?: null,
                'correction_reason' => $changed ? $this->correctionReason : $attendance->correction_reason,
                'recorded_by' => auth()->id(),
            ])->save();

            // Hanya kirim pemberitahuan sekali: saat pertama dicatat Alpa atau baru diubah menjadi Alpa
            if ($row['status'] === 'A' && ($attendance->wasRecentlyCreated || $attendance->wasChanged('status'))) {
                $absent[] = $studentId;
            }
        }

        // Pemberitahuan ketidakhadiran tanpa keterangan ke wali
        foreach (\App\Models\Student::with('guardians.user')->whereIn('id', $absent)->get() as $student) {
            Notifier::users($student->guardians->pluck('user'), 'Ananda tidak hadir',
                ($student->nickname ?: $student->name).' tercatat tidak hadir tanpa keterangan pada '.tanggal($this->date).'. Mohon konfirmasi ke guru.',
                route('parent.attendance'), 'calendar-x');
        }

        $this->alreadySaved = true;
        $this->correctionReason = '';
        $this->toast('Presensi '.tanggal($this->date, 'd M Y').' tersimpan.');
    }

    public function render()
    {
        $group = $this->group();

        return view('livewire.attendance.daily', [
            'groups' => $this->groups(),
            'group' => $group,
            'students' => $group ? $group->students()->orderBy('name')->get()->keyBy('id') : collect(),
            'summary' => collect($this->rows)->countBy('status'),
            'pendingLeaves' => StudentLeaveRequest::where('status', 'pending')
                ->whereIn('student_id', $group?->students()->pluck('id') ?? [])->count(),
        ]);
    }
}
