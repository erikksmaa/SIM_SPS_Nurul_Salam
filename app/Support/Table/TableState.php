<?php

namespace App\Support\Table;

/**
 * Ringkasan state tabel data untuk komponen Blade `x-table.*` (tersedia di view sebagai `$table`).
 */
final class TableState
{
    /**
     * @param  list<Filter>  $filters
     * @param  array<string, string>  $state
     * @param  array<string, string>  $chips  kunci filter => teks chip
     * @param  array<string, string>  $sortable
     * @param  list<int>  $perPageOptions
     */
    public function __construct(
        public readonly array $filters,
        public readonly array $state,
        public readonly array $chips,
        public readonly bool $isModified,
        public readonly array $sortable,
        public readonly string $sort,
        public readonly string $direction,
        public readonly int $perPage,
        public readonly array $perPageOptions,
    ) {}

    public function search(): ?Filter
    {
        foreach ($this->filters as $filter) {
            if ($filter->type === Filter::SEARCH) {
                return $filter;
            }
        }

        return null;
    }

    /**
     * Filter selain kotak cari (ditampilkan di panel filter).
     *
     * @return list<Filter>
     */
    public function panelFilters(): array
    {
        return array_values(array_filter($this->filters, fn (Filter $filter) => $filter->type !== Filter::SEARCH));
    }

    /** Jumlah filter panel yang aktif (untuk lencana tombol "Filter" di HP). */
    public function activePanelCount(): int
    {
        return count(array_filter($this->panelFilters(), fn (Filter $filter) => isset($this->chips[$filter->key])));
    }

    public function isSortedBy(string $column): bool
    {
        return $this->sort === $column;
    }
}
