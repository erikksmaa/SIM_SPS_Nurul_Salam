<?php

namespace App\Livewire\Concerns;

use App\Support\Exports\Csv;
use App\Support\Table\Filter;
use App\Support\Table\TableState;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tabel data: cari, filter per tipe data, chip filter aktif, urut per kolom, jumlah baris per halaman.
 *
 * Halaman cukup mendefinisikan `baseQuery()` (termasuk pembatasan data yang dikunci di kode, mis. guru
 * hanya kelompok yang diampu), `filters()` dan `sortable()`. Semua state tersimpan di query string
 * dengan nama pendek (`?cari=…&status=…&urut=name&arah=asc&baris=50`). Kolom urut hanya diterima bila
 * terdaftar di `sortable()`, sehingga parameter URL tidak pernah masuk mentah ke SQL.
 */
trait WithDataTable
{
    use WithPagination;

    /** @var array<string, mixed> */
    public array $filter = [];

    public string $sort = '';

    public string $direction = '';

    public int $perPage = 25;

    /** @var list<Filter>|null */
    private ?array $filterDefinitions = null;

    /**
     * Query dasar sebelum filter & urutan.
     */
    abstract protected function baseQuery(): Builder;

    /**
     * @return list<Filter>
     */
    abstract protected function filters(): array;

    /**
     * Kolom yang boleh diurutkan: kunci => label.
     *
     * @return array<string, string>
     */
    abstract protected function sortable(): array;

    /**
     * Urutan bawaan: data terbaru di atas.
     *
     * @return array{0: string, 1: 'asc'|'desc'}
     */
    protected function defaultSort(): array
    {
        return ['created_at', 'desc'];
    }

    /**
     * @return list<int>
     */
    protected function perPageOptions(): array
    {
        return [10, 25, 50, 100];
    }

    /**
     * Terapkan urutan ke query. Timpa untuk kolom turunan (mis. nama dari tabel relasi).
     */
    protected function applySort(Builder $query, string $column, string $direction): void
    {
        if (isset($this->sortAliases()[$column])) {
            [$column, $inverted] = $this->sortAliases()[$column];
            $direction = $inverted ? ($direction === 'asc' ? 'desc' : 'asc') : $direction;
        }

        $query->orderBy($query->qualifyColumn($column), $direction)
            ->orderBy($query->getModel()->getQualifiedKeyName(), $direction);
    }

    /**
     * Kunci urut turunan: kunci => [kolom, dibalik?], mis. 'usia' => ['birth_date', true] (usia naik = tanggal lahir turun).
     *
     * @return array<string, array{0: string, 1: bool}>
     */
    protected function sortAliases(): array
    {
        return ['usia' => ['birth_date', true]];
    }

    /**
     * Arah pertama saat judul kolom diklik: tanggal mulai dari yang terbaru, lainnya A–Z.
     */
    protected function initialDirection(string $column): string
    {
        return preg_match('/(_at|date|tanggal)$/', $column) ? 'desc' : 'asc';
    }

    public function mountWithDataTable(): void
    {
        // Definisi filter bisa bergantung pada state lain (mis. tab dari URL) yang baru terisi saat mount
        $this->filterDefinitions = null;
        $this->filter = array_merge($this->filterDefaults(), $this->filter);
    }

    /**
     * @return array<string, array{as: string, except: mixed}>
     */
    protected function queryStringWithDataTable(): array
    {
        $map = [
            'sort' => ['as' => 'urut', 'except' => ''],
            'direction' => ['as' => 'arah', 'except' => ''],
            'perPage' => ['as' => 'baris', 'except' => 25],
        ];

        foreach ($this->filters() as $filter) {
            foreach ($filter->defaults() as $key => $default) {
                $map['filter.'.$key] = ['as' => $key, 'except' => $default];
            }
        }

        return $map;
    }

    public function updatedWithDataTable(string $property): void
    {
        $this->filterDefinitions = null;

        if (str_starts_with($property, 'filter') || $property === 'perPage') {
            $this->resetPage();
        }
    }

    public function sortBy(string $column): void
    {
        if (! array_key_exists($column, $this->sortable())) {
            return;
        }

        [$current, $direction] = $this->activeSort();
        $direction = $current === $column ? ($direction === 'asc' ? 'desc' : 'asc') : $this->initialDirection($column);

        [$this->sort, $this->direction] = [$column, $direction] === $this->defaultSort() ? ['', ''] : [$column, $direction];
        $this->resetPage();
    }

    /** Urutan dari dropdown tampilan kartu, format "kolom:arah". */
    public function sortUsing(string $value): void
    {
        [$column, $direction] = array_pad(explode(':', $value, 2), 2, '');

        if (! array_key_exists($column, $this->sortable()) || ! in_array($direction, ['asc', 'desc'], true)) {
            return;
        }

        [$this->sort, $this->direction] = [$column, $direction] === $this->defaultSort() ? ['', ''] : [$column, $direction];
        $this->resetPage();
    }

    /**
     * Ekspor CSV dari data yang sedang terfilter & terurut (izin diperiksa sebelum query dijalankan).
     */
    public function export(): StreamedResponse
    {
        $export = $this->csvExport();
        abort_if($export === null, 404);
        Gate::authorize($export['permission']);

        return Csv::download($export['name'], $export['headers'], ($export['rows'])());
    }

    /**
     * Definisi ekspor CSV halaman ini; null = tidak ada tombol ekspor.
     *
     * @return array{name: string, permission: string, headers: list<string>, rows: \Closure(): iterable<array<int, mixed>>}|null
     */
    protected function csvExport(): ?array
    {
        return null;
    }

    /** Kosongkan satu filter (tombol × pada chip). */
    public function removeFilter(string $key): void
    {
        foreach ($this->filterDefinitions() as $filter) {
            if ($filter->key === $key) {
                foreach ($filter->stateKeys() as $stateKey) {
                    $this->filter[$stateKey] = '';
                }
            }
        }

        $this->resetPage();
    }

    /** Kembalikan semua filter, urutan & jumlah baris ke bawaan. */
    public function resetFilters(): void
    {
        $this->filter = $this->filterDefaults();
        [$this->sort, $this->direction, $this->perPage] = ['', '', 25];
        $this->resetPage();
    }

    /**
     * Query lengkap: data dasar + filter + urutan (dipakai tabel dan ekspor CSV).
     */
    protected function tableQuery(): Builder
    {
        $query = $this->baseQuery();
        $state = $this->filter;

        foreach ($this->filterDefinitions() as $filter) {
            $filter->apply($query, $state);
        }

        [$column, $direction] = $this->activeSort();
        $this->applySort($query, $column, $direction);

        return $query;
    }

    protected function rows(): LengthAwarePaginator
    {
        return $this->tableQuery()->paginate($this->activePerPage());
    }

    /**
     * @return array{0: string, 1: 'asc'|'desc'}
     */
    protected function activeSort(): array
    {
        [$defaultColumn, $defaultDirection] = $this->defaultSort();

        if (! array_key_exists($this->sort, $this->sortable())) {
            return [$defaultColumn, $defaultDirection];
        }

        $direction = in_array($this->direction, ['asc', 'desc'], true) ? $this->direction : $this->initialDirection($this->sort);

        return [$this->sort, $direction];
    }

    protected function activePerPage(): int
    {
        return in_array($this->perPage, $this->perPageOptions(), true) ? $this->perPage : 25;
    }

    /**
     * Nilai filter yang sudah dinormalisasi, mis. untuk dipakai di luar query (judul, ekspor).
     */
    protected function filterValue(string $stateKey): string
    {
        foreach ($this->filterDefinitions() as $filter) {
            if (in_array($stateKey, $filter->stateKeys(), true)) {
                return $filter->normalize($this->filter)[$stateKey];
            }
        }

        return '';
    }

    /**
     * @return list<Filter>
     */
    protected function filterDefinitions(): array
    {
        return $this->filterDefinitions ??= $this->filters();
    }

    /**
     * @return array<string, string>
     */
    protected function filterDefaults(): array
    {
        return array_merge(...array_map(fn (Filter $filter) => $filter->defaults(), $this->filterDefinitions()) ?: [[]]);
    }

    public function renderingWithDataTable($view): void
    {
        $filters = $this->filterDefinitions();
        $chips = [];
        foreach ($filters as $filter) {
            if (($chip = $filter->chip($this->filter)) !== null) {
                $chips[$filter->key] = $chip;
            }
        }

        $normalized = array_merge(...array_map(fn (Filter $filter) => $filter->normalize($this->filter), $filters) ?: [[]]);
        [$sort, $direction] = $this->activeSort();

        $view->with('table', new TableState(
            filters: $filters,
            state: $normalized,
            chips: $chips,
            isModified: $normalized !== $this->filterDefaults() || $this->sort !== '' || $this->activePerPage() !== 25,
            sortable: $this->sortable(),
            sort: $sort,
            direction: $direction,
            perPage: $this->activePerPage(),
            perPageOptions: $this->perPageOptions(),
        ));
    }
}
