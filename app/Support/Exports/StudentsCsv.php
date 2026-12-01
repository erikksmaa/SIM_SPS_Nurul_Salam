<?php

namespace App\Support\Exports;

use App\Models\Student;

/** Kolom CSV buku induk peserta didik. */
class StudentsCsv
{
    public const WITH = ['classGroup', 'guardians'];

    /**
     * @return list<string>
     */
    public static function headers(): array
    {
        return ['NIS', 'NISN', 'NIK', 'Nama', 'Panggilan', 'L/P', 'Tempat lahir', 'Tanggal lahir', 'Agama', 'Kelompok', 'Status', 'Tanggal masuk', 'Alamat',
            'Nama ayah', 'HP ayah', 'Pekerjaan ayah', 'Nama ibu', 'HP ibu', 'Pekerjaan ibu'];
    }

    /**
     * @return list<mixed>
     */
    public static function row(Student $s): array
    {
        $ayah = $s->guardians->firstWhere('relation', 'ayah');
        $ibu = $s->guardians->firstWhere('relation', 'ibu');

        return [$s->nis, $s->nisn, $s->nik, $s->name, $s->nickname, $s->gender, $s->birth_place, $s->birth_date?->format('Y-m-d'),
            $s->religion, $s->classGroup?->name, $s->status_label, $s->enrolled_at?->format('Y-m-d'), $s->address,
            $ayah?->name, $ayah?->phone, $ayah?->occupation, $ibu?->name, $ibu?->phone, $ibu?->occupation];
    }
}
