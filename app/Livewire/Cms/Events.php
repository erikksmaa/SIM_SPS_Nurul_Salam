<?php

namespace App\Livewire\Cms;

use App\Livewire\Concerns\Toasts;
use App\Models\Event;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Agenda & kalender akademik (tersinkron ke website & portal wali) */
#[Layout('components.layouts.app')]
#[Title('Agenda & Kalender')]
class Events extends Component
{
    use Toasts;

    #[Url(as: 'bulan')]
    public string $month = '';

    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];

    public function mount(): void
    {
        $this->month = $this->month ?: now()->format('Y-m');
    }

    protected function canManage(): bool
    {
        return auth()->user()->hasRole('admin', 'tu', 'kepsek');
    }

    public function shift(int $delta): void
    {
        $this->month = Carbon::createFromFormat('Y-m-d', $this->month.'-01')->addMonths($delta)->format('Y-m');
    }

    public function create(?string $date = null): void
    {
        abort_unless($this->canManage(), 403);
        $this->resetValidation();
        $this->editingId = null;
        $d = $date ?: today()->toDateString();
        $this->form = ['title' => '', 'description' => '', 'type' => 'kegiatan', 'start_at' => $d.'T08:00', 'end_at' => '', 'location' => '', 'is_public' => true, 'is_holiday' => false];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $e = Event::findOrFail($id);
        $this->editingId = $id;
        $this->form = [...$e->only(['title', 'description', 'type', 'location', 'is_public', 'is_holiday']),
            'start_at' => $e->start_at->format('Y-m-d\TH:i'), 'end_at' => $e->end_at?->format('Y-m-d\TH:i') ?? ''];
        $this->showForm = true;
    }

    public function save(): void
    {
        abort_unless($this->canManage(), 403);
        $data = $this->validate([
            'form.title' => 'required|string|max:150',
            'form.description' => 'nullable|string|max:1000',
            'form.type' => 'required|in:'.implode(',', array_keys(Event::TYPES)),
            'form.start_at' => 'required|date',
            'form.end_at' => 'nullable|date|after_or_equal:form.start_at',
            'form.location' => 'nullable|string|max:150',
            'form.is_public' => 'boolean',
            'form.is_holiday' => 'boolean',
        ], [], ['form.title' => 'judul', 'form.start_at' => 'waktu mulai'])['form'];

        $data['end_at'] = $data['end_at'] ?: null;
        $data['is_holiday'] = $data['is_holiday'] || $data['type'] === 'libur';
        Event::updateOrCreate(['id' => $this->editingId], $data + ['created_by' => auth()->id()]);
        $this->showForm = false;
        $this->toast('Agenda disimpan.');
    }

    public function delete(int $id): void
    {
        abort_unless($this->canManage(), 403);
        Event::findOrFail($id)->delete();
        $this->showForm = false;
        $this->toast('Agenda dihapus.');
    }

    public function render()
    {
        $start = Carbon::createFromFormat('Y-m-d', $this->month.'-01')->startOfMonth();
        $gridStart = $start->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $start->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $events = Event::whereBetween('start_at', [$gridStart, $gridEnd->copy()->endOfDay()])->orderBy('start_at')->get()
            ->groupBy(fn ($e) => $e->start_at->toDateString());

        return view('livewire.cms.events', [
            'start' => $start,
            'gridStart' => $gridStart,
            'gridEnd' => $gridEnd,
            'events' => $events,
            'canManage' => $this->canManage(),
        ]);
    }
}
