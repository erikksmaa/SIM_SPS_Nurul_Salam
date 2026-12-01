<?php

namespace App\Support\Exports;

use App\Models\PpdbRegistration;

/** Kolom CSV rekap pendaftar PPDB. */
class PpdbCsv
{
    public const WITH = ['period'];

    /**
     * @return list<string>
     */
    public static function headers(): array
    {
        return ['No. daftar', 'Periode', 'Nama anak', 'L/P', 'Tgl lahir', 'Usia', 'Ayah', 'Ibu', 'WhatsApp', 'Email', 'Status', 'Tanggal daftar'];
    }

    /**
     * @return list<mixed>
     */
    public static function row(PpdbRegistration $r): array
    {
        return [
            $r->registration_number, $r->period->name, $r->child_name, $r->gender, $r->birth_date->format('Y-m-d'), umur($r->birth_date),
            $r->father_name, $r->mother_name, $r->contact_phone, $r->contact_email, $r->status_label, $r->created_at->format('Y-m-d H:i'),
        ];
    }
}
