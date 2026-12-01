<?php

namespace App\Livewire\Reports;

use App\Livewire\Concerns\Toasts;
use App\Models\ActivityLog;
use App\Models\DevelopmentAspect;
use App\Models\DevelopmentReport;
use App\Models\Observation;
use App\Support\Notifier;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Alur: Draf → Diajukan → (Revisi) → Disahkan (terkunci) → Terbit ke wali
 */
#[Layout('components.layouts.app')]
class Edit extends Component
{
    use Toasts;

    public DevelopmentReport $report;

    public array $narratives = [];

    public string $teacherNote = '';

    public string $homeRecommendation = '';

    public string $revisionNote = '';

    public function mount(DevelopmentReport $report): void
    {
        $user = auth()->user();
        $allowed = $user->can('laporan_perkembangan.lihat') && (! $user->isLimitedToTaughtGroups() || $report->classGroup?->isTaughtBy($user));
        abort_unless($allowed, 403);

        $this->report = $report;
        $this->narratives = $report->narratives ?? [];
        $this->teacherNote = (string) $report->teacher_note;
        $this->homeRecommendation = (string) $report->home_recommendation;
    }

    protected function canEdit(): bool
    {
        return auth()->user()->can('laporan_perkembangan.kelola') && in_array($this->report->status, ['draft', 'revision'], true);
    }

    public function save(bool $submit = false): void
    {
        abort_unless($this->canEdit(), 403);

        $this->validate([
            'narratives.*' => 'nullable|string|max:3000',
            'teacherNote' => 'nullable|string|max:2000',
            'homeRecommendation' => 'nullable|string|max:2000',
        ]);

        if ($submit) {
            $empty = DevelopmentAspect::ordered()->filter(fn ($a) => blank($this->narratives[$a->code] ?? null));
            if ($empty->isNotEmpty()) {
                $this->addError('narratives', 'Narasi belum lengkap: '.$empty->pluck('name')->implode(', ').'.');

                return;
            }
        }

        $this->report->update([
            'narratives' => $this->narratives,
            'teacher_note' => $this->teacherNote,
            'home_recommendation' => $this->homeRecommendation,
            'teacher_id' => auth()->id(),
            ...($submit ? ['status' => 'submitted', 'submitted_at' => now(), 'revision_note' => null] : []),
        ]);

        if ($submit) {
            Notifier::roles(['kepsek'], 'Laporan menunggu pengesahan', 'Laporan '.$this->report->student->name.' diajukan oleh '.auth()->user()->name.'.',
                route('reports.edit', $this->report), 'file-text');
        }

        $this->toast($submit ? 'Laporan diajukan ke kepala sekolah.' : 'Draf disimpan.');
    }

    public function approve(): void
    {
        abort_unless(auth()->user()->can('laporan_perkembangan.setujui') && $this->report->status === 'submitted', 403);
        abort_if($this->report->teacher_id === auth()->id(), 403, 'Pengaju tidak dapat mengesahkan laporannya sendiri.');

        $this->report->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]);
        ActivityLog::record('approved', $this->report);
        $this->toast('Laporan disahkan dan dikunci.');
    }

    public function requestRevision(): void
    {
        abort_unless(auth()->user()->can('laporan_perkembangan.setujui') && $this->report->status === 'submitted', 403);
        $this->validate(['revisionNote' => 'required|string|min:5|max:1000'], [], ['revisionNote' => 'catatan revisi']);

        $this->report->update(['status' => 'revision', 'revision_note' => $this->revisionNote]);
        Notifier::users([$this->report->teacher], 'Laporan perlu revisi', $this->report->student->name.': '.$this->revisionNote, route('reports.edit', $this->report), 'undo-2');
        $this->revisionNote = '';
        $this->toast('Permintaan revisi dikirim ke guru.');
    }

    public function publish(): void
    {
        abort_unless((auth()->user()->can('laporan_perkembangan.setujui') || auth()->user()->can('laporan_perkembangan.kelola')) && $this->report->status === 'approved', 403);

        $this->report->update(['status' => 'published', 'published_at' => now()]);
        ActivityLog::record('published', $this->report);

        $parents = $this->report->student->guardians()->with('user')->get()->pluck('user');
        Notifier::users($parents, 'Laporan perkembangan terbit', 'Laporan '.$this->report->academicYear->label.' untuk '.$this->report->student->name.' sudah dapat dibaca.',
            route('parent.development'), 'file-text', mail: true);

        $this->toast('Laporan terbit ke portal orang tua.');
    }

    public function render()
    {
        $this->report->load(['student.classGroup', 'academicYear', 'teacher', 'approver']);
        $year = $this->report->academicYear;

        return view('livewire.reports.edit', [
            'aspects' => DevelopmentAspect::ordered(),
            'observations' => Observation::with('indicator')->where('student_id', $this->report->student_id)
                ->whereBetween('observed_at', [$year->start_date, $year->end_date])->latest('observed_at')->get()->groupBy('development_aspect_id'),
            'canEdit' => $this->canEdit(),
        ])->title('Laporan '.$this->report->student->name);
    }
}
