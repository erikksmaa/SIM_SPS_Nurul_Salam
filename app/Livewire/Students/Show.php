<?php

namespace App\Livewire\Students;

use App\Livewire\Concerns\Toasts;
use App\Models\Attendance;
use App\Models\DevelopmentAspect;
use App\Models\GrowthRecord;
use App\Models\HealthIncident;
use App\Models\Student;
use App\Models\StudentGroupHistory;
use App\Support\Notifier;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Show extends Component
{
    use Toasts;

    public Student $student;

    #[Url]
    public string $tab = 'biodata';

    public bool $showGrowth = false;
    public array $growth = [];

    public bool $showIncident = false;
    public array $incident = [];

    public bool $showStatus = false;
    public string $newStatus = '';
    public string $statusReason = '';

    public function mount(Student $student): void
    {
        abort_unless($student->isAccessibleBy(auth()->user()), 403);
        $this->student = $student;
    }

    protected function canManageHealth(): bool
    {
        $user = auth()->user();

        return $user->hasRole('tu') || ($user->hasRole('guru') && $this->student->classGroup?->isTaughtBy($user));
    }

    public function openGrowth(): void
    {
        abort_unless($this->canManageHealth(), 403);
        $this->growth = ['measured_at' => today()->toDateString(), 'weight' => '', 'height' => '', 'head_circumference' => '', 'note' => ''];
        $this->showGrowth = true;
    }

    public function saveGrowth(): void
    {
        abort_unless($this->canManageHealth(), 403);
        $data = $this->validate([
            'growth.measured_at' => 'required|date|before_or_equal:today',
            'growth.weight' => 'nullable|numeric|between:5,60',
            'growth.height' => 'nullable|numeric|between:50,160',
            'growth.head_circumference' => 'nullable|numeric|between:30,60',
            'growth.note' => 'nullable|string|max:200',
        ], [], ['growth.weight' => 'berat badan', 'growth.height' => 'tinggi badan'])['growth'];

        $this->student->growthRecords()->create(collect($data)->map(fn ($v) => $v === '' ? null : $v)->all() + ['recorded_by' => auth()->id()]);
        $this->showGrowth = false;
        $this->toast('Data pertumbuhan dicatat.');
    }

    public function openIncident(): void
    {
        abort_unless($this->canManageHealth(), 403);
        $this->incident = ['occurred_at' => now()->format('Y-m-d\TH:i'), 'type' => 'sakit', 'description' => '', 'action_taken' => '', 'guardian_notified' => true];
        $this->showIncident = true;
    }

    public function saveIncident(): void
    {
        abort_unless($this->canManageHealth(), 403);
        $data = $this->validate([
            'incident.occurred_at' => 'required|date',
            'incident.type' => 'required|in:'.implode(',', array_keys(HealthIncident::TYPES)),
            'incident.description' => 'required|string|max:1000',
            'incident.action_taken' => 'nullable|string|max:1000',
            'incident.guardian_notified' => 'boolean',
        ], [], ['incident.description' => 'kronologi'])['incident'];

        $this->student->healthIncidents()->create($data + ['recorded_by' => auth()->id()]);

        if ($data['guardian_notified']) {
            Notifier::users($this->student->guardians()->with('user')->get()->pluck('user'),
                'Catatan kesehatan '.($this->student->nickname ?: $this->student->name),
                HealthIncident::TYPES[$data['type']].': '.$data['description'],
                route('parent.home'), 'heart-pulse');
        }

        $this->showIncident = false;
        $this->toast('Catatan kesehatan disimpan'.($data['guardian_notified'] ? ' dan wali diberi tahu.' : '.'));
    }

    public function openStatus(): void
    {
        Gate::authorize('kelola-siswa');
        $this->newStatus = $this->student->status;
        $this->statusReason = '';
        $this->showStatus = true;
    }

    public function saveStatus(): void
    {
        Gate::authorize('kelola-siswa');
        $this->validate([
            'newStatus' => 'required|in:'.implode(',', array_keys(Student::STATUSES)),
            'statusReason' => 'required_unless:newStatus,aktif|nullable|string|max:255',
        ], [], ['statusReason' => 'keterangan']);

        $leaving = in_array($this->newStatus, ['mutasi', 'lulus', 'nonaktif'], true);

        $this->student->update([
            'status' => $this->newStatus,
            'left_at' => $leaving ? today() : null,
            'left_reason' => $leaving ? $this->statusReason : null,
        ]);

        if ($leaving) {
            // Riwayat kelompok ditutup; tagihan yang belum dibayar tetap tercatat untuk ditindaklanjuti bendahara
            StudentGroupHistory::where('student_id', $this->student->id)->whereNull('ended_at')
                ->update(['ended_at' => today(), 'note' => Student::STATUSES[$this->newStatus]]);
        }

        $this->showStatus = false;
        $this->toast('Status diperbarui menjadi '.Student::STATUSES[$this->newStatus].'.');
    }

    public function render()
    {
        $student = $this->student->load(['classGroup.homeroomTeacher', 'guardians.user']);

        $data = ['canManageHealth' => $this->canManageHealth()];

        if ($this->tab === 'kesehatan') {
            $records = $student->growthRecords()->get();
            $data['growthRecords'] = $records;
            $data['incidents'] = $student->healthIncidents()->with('recorder')->get();
            $data['chart'] = [
                'type' => 'line',
                'data' => [
                    'labels' => $records->map(fn ($r) => $r->measured_at->translatedFormat('M y'))->all(),
                    'datasets' => [
                        ['label' => 'Berat (kg)', 'data' => $records->pluck('weight')->all(), 'borderColor' => '#2f8068', 'backgroundColor' => '#2f8068', 'tension' => .35, 'yAxisID' => 'y'],
                        ['label' => 'Tinggi (cm)', 'data' => $records->pluck('height')->all(), 'borderColor' => '#f5b52e', 'backgroundColor' => '#f5b52e', 'tension' => .35, 'yAxisID' => 'y1'],
                    ],
                ],
                'options' => [
                    'maintainAspectRatio' => false,
                    'scales' => [
                        'y' => ['position' => 'left', 'title' => ['display' => true, 'text' => 'kg']],
                        'y1' => ['position' => 'right', 'grid' => ['drawOnChartArea' => false], 'title' => ['display' => true, 'text' => 'cm']],
                    ],
                ],
            ];
        }

        if ($this->tab === 'kehadiran') {
            $data['attendanceSummary'] = $student->attendances()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
            $data['attendances'] = $student->attendances()->latest('date')->take(30)->get();
        }

        if ($this->tab === 'perkembangan') {
            $data['aspects'] = DevelopmentAspect::ordered();
            $data['observations'] = $student->observations()->with(['aspect', 'indicator', 'recorder'])->take(50)->get()->groupBy('development_aspect_id');
            $data['reports'] = $student->reports()->with('academicYear')->latest()->get();
        }

        if ($this->tab === 'keuangan') {
            $data['invoices'] = $student->invoices()->with('feeType')->get();
        }

        if ($this->tab === 'riwayat') {
            $data['histories'] = $student->groupHistories()->with(['classGroup', 'academicYear'])->get();
        }

        return view('livewire.students.show', $data)->title($student->name);
    }
}
