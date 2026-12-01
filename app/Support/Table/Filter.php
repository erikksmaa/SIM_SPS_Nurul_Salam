<?php

namespace App\Support\Table;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Definisi satu filter tabel data (lihat WithDataTable).
 *
 * Nilai filter datang dari URL sehingga tidak dipercaya: setiap nilai dinormalisasi lebih dulu
 * (pilihan di luar daftar, tanggal/angka tidak valid diabaikan) sebelum menyentuh query.
 */
final class Filter
{
    public const SEARCH = 'search';

    public const SELECT = 'select';

    public const BOOLEAN = 'boolean';

    public const DATE_RANGE = 'date_range';

    public const NUMBER_RANGE = 'number_range';

    private string $default = '';

    private ?string $placeholder = null;

    private ?string $prefix = null;

    /** @var array<string, string>|null */
    private ?array $resolvedOptions = null;

    /**
     * @param  string|list<string>|Closure|null  $target  Kolom (atau daftar kolom pencarian), atau closure query khusus.
     * @param  array<array-key, string>|Collection<array-key, string>|Closure  $options
     */
    private function __construct(
        public readonly string $type,
        public readonly string $key,
        public readonly string $label,
        private readonly string|array|Closure|null $target,
        private readonly array|Collection|Closure $options = [],
    ) {}

    /**
     * Kotak cari. `$columns` berisi kolom (boleh `relasi.kolom`) atau closure `fn ($query, $term)`.
     *
     * @param  list<string>|Closure  $columns
     */
    public static function search(string $key, array|Closure $columns, string $placeholder = 'Cari...'): self
    {
        return (new self(self::SEARCH, $key, 'Cari', $columns))->placeholder($placeholder);
    }

    /**
     * Pilihan tetap. Tanpa `$column`, kolom = kunci filter; closure `fn ($query, $value)` untuk aturan khusus.
     *
     * @param  array<array-key, string>|Collection<array-key, string>|Closure  $options
     */
    public static function select(string $key, string $label, array|Collection|Closure $options, string|Closure|null $column = null): self
    {
        return new self(self::SELECT, $key, $label, $column ?? $key, $options);
    }

    /**
     * Pilihan dari tabel lain (mis. kelompok), difilter lewat kolom kunci asing.
     *
     * @param  array<array-key, string>|Collection<array-key, string>|Closure  $options
     */
    public static function relation(string $key, string $label, string|Closure $column, array|Collection|Closure $options): self
    {
        return new self(self::SELECT, $key, $label, $column, $options);
    }

    /**
     * Usia dalam tahun penuh (hari ini), dihitung dari kolom tanggal lahir.
     *
     * @param  list<int>  $years
     */
    public static function age(string $key, string $label, string $birthDateColumn, array $years): self
    {
        $options = collect($years)->mapWithKeys(fn (int $year) => [$year => $year.' tahun'])->all();

        return new self(self::SELECT, $key, $label, function (Builder $query, string $year) use ($birthDateColumn) {
            $query->whereDate($query->qualifyColumn($birthDateColumn), '<=', today()->subYears((int) $year))
                ->whereDate($query->qualifyColumn($birthDateColumn), '>', today()->subYears((int) $year + 1));
        }, $options);
    }

    public static function dateRange(string $key, string $label, string $column): self
    {
        return new self(self::DATE_RANGE, $key, $label, $column);
    }

    public static function numberRange(string $key, string $label, string $column, ?string $prefix = 'Rp'): self
    {
        $filter = new self(self::NUMBER_RANGE, $key, $label, $column);
        $filter->prefix = $prefix;

        return $filter;
    }

    /** Saklar ya/tidak; `$query` (fn ($query)) dijalankan saat aktif. */
    public static function boolean(string $key, string $label, Closure $query): self
    {
        return new self(self::BOOLEAN, $key, $label, $query);
    }

    /** Nilai bawaan (mis. status "aktif"); untuk rentang tanggal gunakan [dari, sampai]. */
    public function default(string|array $value): self
    {
        $this->default = is_array($value) ? implode('|', $value) : $value;

        return $this;
    }

    public function placeholder(string $text): self
    {
        $this->placeholder = $text;

        return $this;
    }

    public function placeholderText(): string
    {
        return $this->placeholder ?? 'Semua '.Str::lower($this->label);
    }

    public function prefix(): ?string
    {
        return $this->prefix;
    }

    /**
     * Kunci state (= nama parameter URL) beserta nilai bawaannya.
     *
     * @return array<string, string>
     */
    public function defaults(): array
    {
        return match ($this->type) {
            self::DATE_RANGE => array_combine($this->stateKeys(), array_pad(explode('|', $this->default), 2, '')),
            self::NUMBER_RANGE => array_fill_keys($this->stateKeys(), ''),
            default => [$this->key => $this->default],
        };
    }

    /**
     * @return list<string>
     */
    public function stateKeys(): array
    {
        return match ($this->type) {
            self::DATE_RANGE => [$this->key.'_dari', $this->key.'_sampai'],
            self::NUMBER_RANGE => [$this->key.'_min', $this->key.'_maks'],
            default => [$this->key],
        };
    }

    /**
     * @return array<string, string>
     */
    public function options(): array
    {
        if ($this->resolvedOptions === null) {
            $options = $this->options instanceof Closure ? ($this->options)() : $this->options;
            $options = $options instanceof Collection ? $options->all() : $options;
            $this->resolvedOptions = [];
            foreach ($options as $value => $text) {
                $this->resolvedOptions[(string) $value] = (string) $text;
            }
        }

        return $this->resolvedOptions;
    }

    /**
     * Ambil nilai filter ini dari state mentah dan buang yang tidak valid.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, string>
     */
    public function normalize(array $state): array
    {
        $clean = [];
        foreach ($this->stateKeys() as $stateKey) {
            $value = $state[$stateKey] ?? '';
            $value = is_scalar($value) ? trim((string) $value) : '';

            $clean[$stateKey] = match ($this->type) {
                self::SEARCH => Str::limit($value, 100, ''),
                self::SELECT => array_key_exists($value, $this->options()) ? $value : '',
                self::BOOLEAN => in_array($value, ['1', 'true'], true) ? '1' : '',
                self::DATE_RANGE => $this->validDate($value) ? $value : '',
                self::NUMBER_RANGE => is_numeric($value) && (float) $value >= 0 ? (string) (0 + $value) : '',
            };
        }

        return $clean;
    }

    /**
     * @param  array<string, mixed>  $state
     */
    public function isActive(array $state): bool
    {
        return array_filter($this->normalize($state), fn ($value) => $value !== '') !== [];
    }

    /**
     * @param  array<string, mixed>  $state
     */
    public function apply(Builder $query, array $state): void
    {
        $values = $this->normalize($state);
        $first = reset($values);

        match ($this->type) {
            self::SEARCH => $first !== '' && $this->applySearch($query, $first),
            self::SELECT => $first !== '' && ($this->target instanceof Closure ? $this->applyClosure($query, $first) : $query->where($query->qualifyColumn($this->target), $first)),
            self::BOOLEAN => $first !== '' && $this->applyClosure($query, $first),
            self::DATE_RANGE => $this->applyRange($query, $values, true),
            self::NUMBER_RANGE => $this->applyRange($query, $values, false),
        };
    }

    /**
     * Teks chip filter aktif, mis. "Status: Aktif"; null bila filter tidak aktif.
     *
     * @param  array<string, mixed>  $state
     */
    public function chip(array $state): ?string
    {
        if (! $this->isActive($state)) {
            return null;
        }

        $values = array_values($this->normalize($state));

        return match ($this->type) {
            self::SEARCH => 'Cari: “'.$values[0].'”',
            self::SELECT => $this->label.': '.$this->options()[$values[0]],
            self::BOOLEAN => $this->label,
            self::DATE_RANGE => $this->label.': '.$this->rangeText($values, fn ($date) => tanggal($date, 'j M Y')),
            self::NUMBER_RANGE => $this->label.': '.$this->rangeText($values, fn ($number) => $this->prefix === 'Rp' ? rupiah($number) : number_format((float) $number, 0, ',', '.').($this->prefix ? ' '.$this->prefix : '')),
        };
    }

    private function applySearch(Builder $query, string $term): void
    {
        if ($this->target instanceof Closure) {
            $this->applyClosure($query, $term);

            return;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

        $query->where(function (Builder $query) use ($like) {
            foreach ($this->target as $column) {
                if (str_contains($column, '.')) {
                    [$relation, $field] = [Str::beforeLast($column, '.'), Str::afterLast($column, '.')];
                    $query->orWhereHas($relation, fn (Builder $q) => $q->where($q->qualifyColumn($field), 'like', $like));
                } else {
                    $query->orWhere($query->qualifyColumn($column), 'like', $like);
                }
            }
        });
    }

    /**
     * Closure dibungkus `where(...)` bersarang agar `orWhere` di dalamnya tidak lolos dari pembatasan data lain.
     */
    private function applyClosure(Builder $query, string $value): void
    {
        $query->where(fn (Builder $nested) => ($this->target)($nested, $value));
    }

    /**
     * @param  array<string, string>  $values
     */
    private function applyRange(Builder $query, array $values, bool $dates): void
    {
        [$from, $to] = array_values($values);
        $column = $query->qualifyColumn($this->target);

        if ($from !== '') {
            $dates ? $query->whereDate($column, '>=', $from) : $query->where($column, '>=', $from);
        }
        if ($to !== '') {
            $dates ? $query->whereDate($column, '<=', $to) : $query->where($column, '<=', $to);
        }
    }

    /**
     * @param  list<string>  $values
     */
    private function rangeText(array $values, Closure $format): string
    {
        [$from, $to] = $values;

        return match (true) {
            $from !== '' && $to !== '' => $format($from).' – '.$format($to),
            $from !== '' => ($this->type === self::DATE_RANGE ? 'sejak ' : 'min. ').$format($from),
            default => ($this->type === self::DATE_RANGE ? 'sampai ' : 'maks. ').$format($to),
        };
    }

    private function validDate(string $value): bool
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            return false;
        }

        return $date !== false && $date !== null && $date->format('Y-m-d') === $value;
    }
}
