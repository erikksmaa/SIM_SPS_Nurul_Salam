<?php

namespace App\Livewire\Cms;

use App\Livewire\Concerns\Toasts;
use App\Models\Event;
use App\Models\EventCategory;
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

    public bool $showCategories = false;

    /** @var list<array{id: int|null, name: string, color: string}> */
    public array $categories = [];

    public function mount(): void
    {
        $this->month = $this->month ?: now()->format('Y-m');
    }

    protected function canManage(): bool
    {
        return auth()->user()->can('agenda.kelola');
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
        $this->form = ['title' => '', 'description' => '', 'type' => 'kegiatan', 'event_category_id' => (string) EventCategory::orderBy('sort')->value('id'), 'start_at' => $d.'T08:00', 'end_at' => '', 'location' => '', 'is_public' => true, 'is_holiday' => false];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $e = Event::findOrFail($id);
        $this->editingId = $id;
        $this->form = [...$e->only(['title', 'description', 'type', 'location', 'is_public', 'is_holiday']), 'event_category_id' => (string) $e->event_category_id,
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
            'form.event_category_id' => 'nullable|exists:event_categories,id',
            'form.start_at' => 'required|date',
            'form.end_at' => 'nullable|date|after_or_equal:form.start_at',
            'form.location' => 'nullable|string|max:150',
            'form.is_public' => 'boolean',
            'form.is_holiday' => 'boolean',
        ], [], ['form.title' => 'judul', 'form.start_at' => 'waktu mulai'])['form'];

        $data['end_at'] = $data['end_at'] ?: null;
        $data['event_category_id'] = $data['event_category_id'] ?: null;
        $data['is_holiday'] = $data['is_holiday'] || $data['type'] === 'libur';
        Event::updateOrCreate(['id' => $this->editingId], $data + ['created_by' => auth()->id()]);
        $this->showForm = false;
        $this->toast('Agenda disimpan.');
    }

    /** Kategori berwarna untuk kalender website (Kegiatan Sekolah, Libur, Parenting, …). */
    public function manageCategories(): void
    {
        abort_unless($this->canManage(), 403);
        $this->resetValidation();
        $this->categories = EventCategory::orderBy('sort')->get(['id', 'name', 'color'])->toArray();
        $this->showCategories = true;
    }

    public function addCategory(): void
    {
        $this->categories[] = ['id' => null, 'name' => '', 'color' => '#5c391e'];
    }

    public function removeCategory(int $index): void
    {
        unset($this->categories[$index]);
        $this->categories = array_values($this->categories);
    }

    public function saveCategories(): void
    {
        abort_unless($this->canManage(), 403);
        $this->validate([
            'categories.*.name' => 'required|string|max:60',
            'categories.*.color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [], ['categories.*.name' => 'nama kategori', 'categories.*.color' => 'warna']);

        $keep = [];
        foreach (array_values($this->categories) as $index => $category) {
            $keep[] = EventCategory::updateOrCreate(['id' => $category['id']], ['name' => trim($category['name']), 'color' => strtolower($category['color']), 'sort' => $index + 1])->id;
        }
        EventCategory::whereNotIn('id', $keep)->delete();

        $this->showCategories = false;
        $this->toast('Kategori agenda disimpan.');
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

        $events = Event::with('category')->whereBetween('start_at', [$gridStart, $gridEnd->copy()->endOfDay()])->orderBy('start_at')->get()
            ->groupBy(fn ($e) => $e->start_at->toDateString());

        return view('livewire.cms.events', [
            'start' => $start,
            'gridStart' => $gridStart,
            'gridEnd' => $gridEnd,
            'events' => $events,
            'canManage' => $this->canManage(),
            'categoryOptions' => EventCategory::orderBy('sort')->pluck('name', 'id'),
            'legend' => EventCategory::orderBy('sort')->get(),
        ]);
    }
}
