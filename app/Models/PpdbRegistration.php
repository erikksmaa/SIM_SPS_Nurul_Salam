<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PpdbRegistration extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = [
        'birth_date' => 'date',
        'interview_at' => 'datetime',
        'verified_at' => 'datetime',
        'decided_at' => 'datetime',
    ];

    /** Status beserta label & warna badge */
    public const STATUSES = [
        'submitted' => ['Menunggu Verifikasi', 'amber'],
        'revision' => ['Perlu Perbaikan', 'orange'],
        'verified' => ['Terverifikasi', 'sky'],
        'interview' => ['Jadwal Observasi', 'violet'],
        'accepted' => ['Diterima', 'emerald'],
        'waitlisted' => ['Daftar Tunggu', 'slate'],
        'rejected' => ['Tidak Diterima', 'rose'],
        'reenrolled' => ['Daftar Ulang Lunas', 'teal'],
        'converted' => ['Menjadi Peserta Didik', 'emerald'],
    ];

    public const DOCUMENT_TYPES = [
        'akta' => 'Akta Kelahiran',
        'kk' => 'Kartu Keluarga',
        'foto' => 'Pas Foto Anak',
        'ktp_ortu' => 'KTP Orang Tua',
        'kia' => 'KIA / Kartu Imunisasi',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(PpdbPeriod::class, 'ppdb_period_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PpdbDocument::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? 'slate';
    }

    public function getAgeInMonthsAttribute(): int
    {
        return (int) $this->birth_date->diffInMonths(now());
    }

    public function activityLabel(): string
    {
        return 'Pendaftar PPDB: '.$this->child_name.' ('.$this->registration_number.')';
    }
}
