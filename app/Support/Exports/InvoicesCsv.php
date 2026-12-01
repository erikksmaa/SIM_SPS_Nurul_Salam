<?php

namespace App\Support\Exports;

use App\Models\Invoice;

/** Kolom CSV tagihan & tunggakan. */
class InvoicesCsv
{
    public const WITH = ['student.classGroup', 'registration', 'feeType'];

    /**
     * @return list<string>
     */
    public static function headers(): array
    {
        return ['No. tagihan', 'Nama', 'Kelompok', 'Jenis', 'Judul', 'Periode', 'Nominal', 'Potongan', 'Terbayar', 'Sisa', 'Jatuh tempo', 'Status'];
    }

    /**
     * @return list<mixed>
     */
    public static function row(Invoice $i): array
    {
        return [
            $i->number, $i->payer_name, $i->student?->classGroup?->name, $i->feeType->name, $i->title, $i->period,
            $i->amount, $i->discount, $i->paid_amount, $i->remaining, $i->due_date?->format('Y-m-d'), $i->status_label,
        ];
    }
}
