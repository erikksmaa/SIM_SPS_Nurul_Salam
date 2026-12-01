<?php

namespace App\Livewire\Learning;

use App\Livewire\Concerns\ScopesTeacherGroups;
use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\DevelopmentAspect;
use App\Models\LessonPlan;
use App\Support\Notifier;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Perencanaan pembelajaran RPPM/RPPH: tema, indikator, langkah kegiatan, templat, tinjauan kepsek */
#[Layout('components.layouts.app')]
#[Title('Perencanaan Pembelajaran')]
class LessonPlans extends Component
{
    use ScopesTeacherGroups, Toasts, WithDataTable;

    public bool $showForm = false;

    public bool $showDetail = false;

    public ?int $editingId = null;

    public ?int $detailId = null;

    public array $form = [];

    public string $reviewNote = '';

    /** Hanya rencana di kelompok yang boleh diakses (guru: kelompok yang diampu). */
    protected function baseQuery(): Builder
    {
        return LessonPlan::with(['classGroup', 'creator', 'parent'])->withCount('dailyPlans')
            ->whereIn('class_group_id', $this->accessibleGroups()->pluck('id'));
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['theme', 'sub_theme'], 'Cari tema / subtema...'),
            Filter::relation('kelompok', 'Kelompok', 'class_group_id', fn () => $this->accessibleGroups()->pluck('name', 'id')),
            Filter::select('jenis', 'Jenis', ['rppm' => 'RPPM', 'rpph' => 'RPPH'], 'type'),
            Filter::select('status', 'Status', collect(LessonPlan::STATUSES)->map(fn ($s) => $s[0])),
            Filter::dateRange('tanggal', 'Periode', 'start_date'),
        ];
    }

    protected function sortable(): array
    {
        return ['start_date' => 'Periode', 'theme' => 'Tema', 'created_at' => 'Waktu dibuat'];
    }

    protected function defaultSort(): array
    {
        return ['start_date', 'desc'];
    }

    public function create(string $type = 'rppm', ?int $parentId = null, ?int $templateId = null): void
    {
        Gate::authorize('perencanaan.kelola');
        $this->resetValidation();
        $this->editingId = null;

        $source = $templateId ? LessonPlan::findOrFail($templateId) : ($parentId ? LessonPlan::findOrFail($parentId) : null);
        if ($source && ! $source->is_template) {
            $this->ensureGroupAccess($source->class_group_id);
        }

        // Pada hari Minggu, rencana default untuk pekan berikutnya
        $start = $parentId ? $source->start_date->copy() : today()->addDays(today()->isSunday() ? 1 : 0)->startOfWeek();
        $this->form = [
            'type' => $source && $templateId ? $source->type : $type,
            'parent_id' => $parentId,
            'class_group_id' => $source?->class_group_id ?? ((int) $this->filterValue('kelompok') ?: $this->accessibleGroups()->first()?->id),
            'theme' => $source?->theme ?? '',
            'sub_theme' => $source?->sub_theme ?? '',
            'week_number' => $source?->week_number,
            'start_date' => $start->toDateString(),
            'end_date' => ($type === 'rpph' || $parentId ? $start : $start->copy()->addDays(4))->toDateString(),
            'objectives' => $source?->objectives ?? '',
            'indicator_ids' => array_map('strval', $source?->indicator_ids ?? []),
            'opening' => $templateId ? $source->opening : '',
            'core' => $templateId ? $source->core : '',
            'closing' => $templateId ? $source->closing : '',
            'materials' => $source?->materials ?? '',
            'assessment' => $source?->assessment ?? '',
            'is_template' => false,
        ];
        if ($templateId) {
            $this->form['class_group_id'] = (int) $this->filterValue('kelompok') ?: $this->accessibleGroups()->first()?->id;
        }
        $this->showDetail = false;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('perencanaan.kelola');
        $plan = LessonPlan::findOrFail($id);
        $this->ensureGroupAccess($plan->class_group_id);
        abort_unless($plan->isEditable(), 422, 'Rencana yang sedang ditinjau atau sudah disetujui tidak dapat diubah.');

        $this->resetValidation();
        $this->editingId = $plan->id;
        $this->form = $plan->only(['type', 'parent_id', 'class_group_id', 'theme', 'sub_theme', 'week_number', 'objectives', 'opening', 'core', 'closing', 'materials', 'assessment', 'is_template']) + [
            'start_date' => $plan->start_date->toDateString(),
            'end_date' => $plan->end_date->toDateString(),
            'indicator_ids' => array_map('strval', $plan->indicator_ids ?? []),
        ];
        $this->showDetail = false;
        $this->showForm = true;
    }

    public function save(bool $submit = false): void
    {
        Gate::authorize('perencanaan.kelola');
        $data = $this->validate([
            'form.type' => 'required|in:rppm,rpph',
            'form.parent_id' => 'nullable|exists:lesson_plans,id',
            'form.class_group_id' => 'required|exists:class_groups,id',
            'form.theme' => 'required|string|max:255',
            'form.sub_theme' => 'nullable|string|max:255',
            'form.week_number' => 'nullable|integer|between:1,53',
            'form.start_date' => 'required|date',
            'form.end_date' => 'required|date|after_or_equal:form.start_date',
            'form.objectives' => 'nullable|string|max:5000',
            'form.indicator_ids' => 'array',
            'form.indicator_ids.*' => 'integer|exists:development_indicators,id',
            'form.opening' => 'nullable|string|max:5000',
            'form.core' => ($submit ? 'required' : 'nullable').'|string|max:10000',
            'form.closing' => 'nullable|string|max:5000',
            'form.materials' => 'nullable|string|max:5000',
            'form.assessment' => 'nullable|string|max:5000',
            'form.is_template' => 'boolean',
        ], [], ['form.theme' => 'tema', 'form.core' => 'kegiatan inti', 'form.class_group_id' => 'kelompok', 'form.end_date' => 'tanggal selesai'])['form'];

        $this->ensureGroupAccess((int) $data['class_group_id']);
        $data['indicator_ids'] = array_map('intval', $data['indicator_ids'] ?? []);
        $data['parent_id'] = $data['parent_id'] ?: null;
        $data['week_number'] = $data['week_number'] ?: null;

        if ($this->editingId) {
            $plan = LessonPlan::findOrFail($this->editingId);
            abort_unless($plan->isEditable(), 422);
            $plan->update($data);
        } else {
            $plan = LessonPlan::create($data + [
                'academic_year_id' => AcademicYear::current()?->id,
                'created_by' => auth()->id(),
                'status' => 'draft',
            ]);
        }

        if ($submit) {
            $this->submitPlan($plan);
        }

        $this->showForm = false;
        $this->toast($submit ? 'Rencana diajukan ke kepala sekolah.' : 'Rencana disimpan.');
    }

    public function submit(int $id): void
    {
        Gate::authorize('perencanaan.kelola');
        $plan = LessonPlan::findOrFail($id);
        $this->ensureGroupAccess($plan->class_group_id);
        $this->submitPlan($plan);
        $this->toast('Rencana diajukan ke kepala sekolah.');
    }

    protected function submitPlan(LessonPlan $plan): void
    {
        abort_unless($plan->isEditable(), 422);
        $plan->update(['status' => 'submitted', 'review_note' => null]);
        Notifier::roles(['kepsek'], strtoupper($plan->type).' menunggu tinjauan', $plan->theme.' · '.$plan->classGroup?->name, route('learning.plans', ['status' => 'submitted']), 'pencil-ruler');
    }

    public function show(int $id): void
    {
        $plan = LessonPlan::findOrFail($id);
        if (auth()->user()->isLimitedToTaughtGroups() && ! $plan->is_template) {
            $this->ensureGroupAccess($plan->class_group_id);
        }
        $this->detailId = $plan->id;
        $this->reviewNote = '';
        $this->showDetail = true;
    }

    public function review(string $decision): void
    {
        Gate::authorize('perencanaan.setujui');
        $plan = LessonPlan::with('creator')->findOrFail($this->detailId);
        abort_unless($plan->status === 'submitted' && in_array($decision, ['approved', 'revision'], true), 422);
        abort_if($plan->created_by === auth()->id(), 403);

        if ($decision === 'revision' && trim($this->reviewNote) === '') {
            $this->addError('reviewNote', 'Tuliskan catatan revisi untuk guru.');

            return;
        }

        $plan->update(['status' => $decision, 'reviewed_by' => auth()->id(), 'reviewed_at' => now(), 'review_note' => $this->reviewNote ?: null]);
        ActivityLog::record($decision === 'approved' ? 'approved' : 'rejected', $plan);
        Notifier::users([$plan->creator], strtoupper($plan->type).($decision === 'approved' ? ' disetujui' : ' perlu revisi'), $plan->theme.($this->reviewNote ? ' — '.$this->reviewNote : ''), route('learning.plans'), 'pencil-ruler');

        $this->showDetail = false;
        $this->toast($decision === 'approved' ? 'Rencana disetujui.' : 'Rencana dikembalikan untuk revisi.');
    }

    public function delete(int $id): void
    {
        Gate::authorize('perencanaan.kelola');
        $plan = LessonPlan::findOrFail($id);
        $this->ensureGroupAccess($plan->class_group_id);
        abort_unless($plan->isEditable() && $plan->created_by === auth()->id(), 403);
        $plan->delete();
        $this->showDetail = false;
        $this->toast('Rencana dihapus.');
    }

    protected function writePermission(): string
    {
        return 'perencanaan.kelola';
    }

    public function render()
    {
        $groups = $this->accessibleGroups();

        $plans = $this->rows();

        return view('livewire.learning.lesson-plans', [
            'plans' => $plans,
            'groups' => $groups->pluck('name', 'id'),
            'templates' => LessonPlan::where(fn ($q) => $q->where('is_template', true)
                ->orWhere(fn ($q) => $q->where('status', 'approved')->whereIn('class_group_id', $groups->pluck('id'))))
                ->latest()->take(30)->get(['id', 'type', 'theme', 'sub_theme', 'is_template']),
            'themes' => LessonPlan::distinct()->orderBy('theme')->pluck('theme'),
            'rppms' => LessonPlan::where('type', 'rppm')->whereIn('class_group_id', $groups->pluck('id'))->latest('start_date')->take(20)->get()->mapWithKeys(fn ($p) => [$p->id => $p->theme.' · '.tanggal($p->start_date, 'd M')]),
            'aspects' => DevelopmentAspect::with(['indicators' => fn ($q) => $q->where('is_active', true)])->orderBy('sort')->get(),
            'detail' => $this->showDetail && $this->detailId ? LessonPlan::with(['classGroup', 'creator', 'reviewer', 'parent', 'dailyPlans'])->find($this->detailId) : null,
            'canWrite' => $this->canWrite(),
            'canReview' => auth()->user()->can('perencanaan.setujui'),
        ]);
    }
}
