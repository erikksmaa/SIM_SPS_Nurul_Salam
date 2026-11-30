<?php

namespace App\Support;

use App\Models\StaffAttendance;

/**
 * Hasil satu percobaan presensi pegawai: kode untuk logika/tes, judul & pesan untuk ditampilkan.
 * tone: success | warning | error | confirm (perlu konfirmasi pulang lebih awal).
 */
final class AttendanceResult
{
    public function __construct(
        public readonly string $code,
        public readonly string $title,
        public readonly string $message,
        public readonly string $tone = 'error',
        public readonly ?StaffAttendance $record = null,
    ) {}

    public static function fail(string $code, string $title, string $message): self
    {
        return new self($code, $title, $message, 'error');
    }

    public function ok(): bool
    {
        return in_array($this->tone, ['success', 'warning'], true);
    }

    public function needsConfirmation(): bool
    {
        return $this->tone === 'confirm';
    }

    /**
     * @return array{code: string, title: string, message: string, tone: string}
     */
    public function toArray(): array
    {
        return ['code' => $this->code, 'title' => $this->title, 'message' => $this->message, 'tone' => $this->tone];
    }
}
