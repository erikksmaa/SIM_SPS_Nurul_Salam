<?php

namespace App\Support\Exports;

use App\Models\CashTransaction;

/** Kolom CSV buku kas. */
class CashCsv
{
    /**
     * @return list<string>
     */
    public static function headers(): array
    {
        return ['Tanggal', 'Keterangan', 'Kategori', 'Akun', 'Masuk', 'Keluar'];
    }

    /**
     * @return list<mixed>
     */
    public static function row(CashTransaction $t): array
    {
        return [$t->date->format('Y-m-d'), $t->description, $t->category, $t->account, $t->type === 'in' ? $t->amount : 0, $t->type === 'out' ? $t->amount : 0];
    }
}
