<?php

namespace App\Support\Exports;

use App\Models\StaffAttendance;

/** Kolom CSV presensi pegawai (satu baris per pegawai per tanggal). */
class StaffAttendanceCsv
{
    public const WITH = ['user.employee', 'recorder'];

    /**
     * @return list<string>
     */
    public static function headers(): array
    {
        return ['Tanggal', 'Nama', 'Jabatan', 'Status', 'Datang', 'Metode datang', 'Terlambat (menit)', 'Pulang', 'Metode pulang', 'Pulang cepat (menit)',
            'Alasan pulang cepat', 'Tanpa presensi pulang', 'Jarak datang (m)', 'Manual', 'Alasan koreksi', 'Dikoreksi oleh', 'Catatan'];
    }

    /**
     * @return list<mixed>
     */
    public static function row(StaffAttendance $r): array
    {
        return [
            $r->date->format('Y-m-d'), $r->user?->name, $r->user?->employee?->position, $r->status_label,
            $r->check_in ? substr($r->check_in, 0, 5) : '', $r->check_in_method ? StaffAttendance::methodLabel($r->check_in_method) : '', $r->late_minutes,
            $r->check_out ? substr($r->check_out, 0, 5) : '', $r->check_out_method ? StaffAttendance::methodLabel($r->check_out_method) : '', $r->early_leave_minutes,
            $r->early_leave_reason, $r->no_check_out ? 'Ya' : '', $r->check_in_distance, $r->is_manual ? 'Ya' : '', $r->manual_reason, $r->recorder?->name, $r->note,
        ];
    }
}
