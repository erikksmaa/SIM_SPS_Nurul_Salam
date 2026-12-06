<?php

namespace App\Livewire\Cms;

use App\Livewire\Concerns\Toasts;
use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\Setting;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Konten halaman Profil website: identitas & legalitas, visi-misi-tujuan-nilai-budaya-motto,
 * sejarah & sambutan, dan penempatan pegawai di bagan struktur organisasi.
 * Daftar berulang disimpan sebagai JSON di tabel settings (dibaca dengan setting_list()).
 */
#[Layout('components.layouts.app')]
#[Title('Profil Sekolah')]
class SchoolProfile extends Component
{
    use Toasts;

    public const TABS = [
        'identitas' => 'Identitas & legalitas',
        'visi' => 'Visi, misi & nilai',
        'sejarah' => 'Sejarah & sambutan',
        'struktur' => 'Struktur organisasi',
    ];

    /** Daftar teks berulang yang dikelola di halaman ini: kunci setting => label */
    public const LISTS = [
        'legalities' => 'Legalitas sekolah',
        'mission' => 'Misi',
        'goals' => 'Tujuan sekolah',
        'cultures' => 'Budaya sekolah',
    ];

    #[Url]
    public string $tab = 'identitas';

    /** @var array<string, string> */
    public array $fields = [];

    /** @var array<string, list<string>> */
    public array $lists = [];

    /** @var list<array{title: string, description: string}> */
    public array $values = [];

    /** @var array<int, array{level: string, order: int|string, show: bool}> */
    public array $structure = [];

    public function mount(): void
    {
        foreach (['foundation', 'curriculum', 'operational_permit', 'accreditation_grade', 'accreditation_predicate', 'accreditation_body', 'accreditation_year', 'vision', 'motto', 'history', 'headmaster_message'] as $key) {
            $this->fields[$key] = (string) setting($key, '');
        }

        foreach (array_keys(self::LISTS) as $key) {
            $this->lists[$key] = array_map('strval', setting_list($key)) ?: [''];
        }

        $this->values = collect(setting_list('values'))
            ->filter(fn ($value) => is_array($value))
            ->map(fn ($value) => ['title' => (string) ($value['title'] ?? ''), 'description' => (string) ($value['description'] ?? '')])
            ->values()->all() ?: [['title' => '', 'description' => '']];

        $this->loadStructure();
    }

    protected function loadStructure(): void
    {
        $this->structure = $this->employees()->mapWithKeys(fn (Employee $e) => [$e->id => [
            'level' => (string) $e->org_level,
            'order' => $e->org_order,
            'show' => $e->show_on_website,
        ]])->all();
    }

    protected function employees()
    {
        return Employee::with('user.roles')
            ->whereHas('user', fn ($q) => $q->where('is_active', true)->whereHas('roles', fn ($r) => $r->whereNotIn('name', ['admin', 'wali'])))->get()
            ->sortBy(fn (Employee $e) => array_search($e->orgLevel(), array_keys(Employee::ORG_LEVELS), true).sprintf('|%05d|', $e->org_order).$e->user->name)
            ->values();
    }

    public function addItem(string $list): void
    {
        if ($list === 'values') {
            $this->values[] = ['title' => '', 'description' => ''];
        } elseif (isset(self::LISTS[$list])) {
            $this->lists[$list][] = '';
        }
    }

    public function removeItem(string $list, int $index): void
    {
        if ($list === 'values') {
            unset($this->values[$index]);
            $this->values = array_values($this->values) ?: [['title' => '', 'description' => '']];
        } elseif (isset(self::LISTS[$list])) {
            unset($this->lists[$list][$index]);
            $this->lists[$list] = array_values($this->lists[$list]) ?: [''];
        }
    }

    public function moveItem(string $list, int $index, int $direction): void
    {
        $items = $list === 'values' ? $this->values : ($this->lists[$list] ?? null);
        $target = $index + $direction;
        if ($items === null || ! isset($items[$index], $items[$target])) {
            return;
        }

        [$items[$index], $items[$target]] = [$items[$target], $items[$index]];
        $list === 'values' ? $this->values = $items : $this->lists[$list] = $items;
    }

    public function saveIdentity(): void
    {
        Gate::authorize('profil_sekolah.kelola');
        $this->validate([
            'fields.foundation' => 'nullable|string|max:150',
            'fields.curriculum' => 'nullable|string|max:150',
            'fields.operational_permit' => 'nullable|string|max:200',
            'fields.accreditation_grade' => 'nullable|string|max:5',
            'fields.accreditation_predicate' => 'nullable|string|max:50',
            'fields.accreditation_body' => 'nullable|string|max:150',
            'fields.accreditation_year' => 'nullable|integer|min:1990|max:'.(date('Y') + 1),
            'lists.legalities.*' => 'nullable|string|max:255',
        ], [], ['fields.accreditation_year' => 'tahun akreditasi', 'lists.legalities.*' => 'legalitas']);

        $this->persist(['foundation', 'curriculum', 'operational_permit', 'accreditation_grade', 'accreditation_predicate', 'accreditation_body', 'accreditation_year'], ['legalities'], 'identitas & legalitas');
    }

    public function saveVision(): void
    {
        Gate::authorize('profil_sekolah.kelola');
        $this->validate([
            'fields.vision' => 'nullable|string|max:500',
            'fields.motto' => 'nullable|string|max:150',
            'lists.mission.*' => 'nullable|string|max:300',
            'lists.goals.*' => 'nullable|string|max:300',
            'lists.cultures.*' => 'nullable|string|max:200',
            'values.*.title' => 'nullable|string|max:60',
            'values.*.description' => 'nullable|string|max:200',
        ], [], ['lists.mission.*' => 'misi', 'lists.goals.*' => 'tujuan', 'lists.cultures.*' => 'budaya', 'values.*.title' => 'nama nilai']);

        $values = collect($this->values)->filter(fn ($value) => filled(trim($value['title'])))
            ->map(fn ($value) => ['title' => trim($value['title']), 'description' => trim($value['description'])])->values()->all();
        Setting::put(['values' => json_encode($values, JSON_UNESCAPED_UNICODE)]);

        $this->persist(['vision', 'motto'], ['mission', 'goals', 'cultures'], 'visi, misi & nilai');
    }

    public function saveHistory(): void
    {
        Gate::authorize('profil_sekolah.kelola');
        $this->validate([
            'fields.history' => 'nullable|string|max:10000',
            'fields.headmaster_message' => 'nullable|string|max:3000',
        ], [], ['fields.history' => 'sejarah', 'fields.headmaster_message' => 'sambutan']);

        $this->persist(['history', 'headmaster_message'], [], 'sejarah & sambutan');
    }

    public function saveStructure(): void
    {
        Gate::authorize('profil_sekolah.kelola');
        $this->validate([
            'structure.*.level' => ['nullable', Rule::in(['', ...array_keys(Employee::ORG_LEVELS)])],
            'structure.*.order' => 'required|integer|min:0|max:999',
            'structure.*.show' => 'boolean',
        ], [], ['structure.*.order' => 'urutan']);

        $employees = Employee::whereKey(array_keys($this->structure))->get()->keyBy('id');
        foreach ($this->structure as $id => $row) {
            $employees[$id]?->update(['org_level' => $row['level'] ?: null, 'org_order' => (int) $row['order'], 'show_on_website' => (bool) $row['show']]);
        }

        $this->loadStructure();
        $this->toast('Struktur organisasi disimpan.');
    }

    /**
     * Simpan isian & daftar ke settings, lalu catat di audit (nilai lama → baru).
     *
     * @param  list<string>  $fieldKeys
     * @param  list<string>  $listKeys
     */
    private function persist(array $fieldKeys, array $listKeys, string $section): void
    {
        $values = [];
        foreach ($fieldKeys as $key) {
            $values[$key] = trim($this->fields[$key]);
        }
        foreach ($listKeys as $key) {
            $items = array_values(array_filter(array_map('trim', $this->lists[$key]), 'filled'));
            $values[$key] = json_encode($items, JSON_UNESCAPED_UNICODE);
            $this->lists[$key] = $items ?: [''];
        }

        $old = collect(array_keys($values))->mapWithKeys(fn ($key) => [$key => setting($key)])->all();
        Setting::put($values);

        $changed = array_keys(array_filter($values, fn ($value, $key) => (string) $old[$key] !== (string) $value, ARRAY_FILTER_USE_BOTH));
        if ($changed) {
            ActivityLog::record('updated', null, ['old' => array_intersect_key($old, array_flip($changed)), 'new' => array_intersect_key($values, array_flip($changed))], 'Mengubah profil sekolah: '.$section);
        }

        $this->toast('Profil sekolah ('.$section.') disimpan.');
    }

    public function render()
    {
        return view('livewire.cms.school-profile', [
            'employees' => $this->tab === 'struktur' ? $this->employees() : collect(),
            'canManage' => auth()->user()->can('profil_sekolah.kelola'),
        ]);
    }
}
