<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/** Surat keluar (dengan pengesahan kepala sekolah) dan agenda surat masuk (dengan disposisi). */
class Letter extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = [
        'letter_date' => 'date',
        'received_at' => 'date',
        'approved_at' => 'datetime',
    ];

    /**
     * Jenis surat keluar beserta kode nomor dan templat isi.
     * Penanda {anak}, {nis}, {ttl}, {kelompok}, {wali}, {tahun_ajaran}, {keperluan}, {sekolah} diganti otomatis.
     *
     * @var array<string, array{label: string, code: string, student: bool, template: string}>
     */
    public const TYPES = [
        'keterangan_aktif' => [
            'label' => 'Surat Keterangan Aktif',
            'code' => 'SKA',
            'student' => true,
            'template' => "Yang bertanda tangan di bawah ini, Kepala {sekolah}, menerangkan bahwa:\n\nNama: {anak}\nNIS: {nis}\nTempat, tanggal lahir: {ttl}\nKelompok: {kelompok}\nNama orang tua/wali: {wali}\n\nadalah benar peserta didik aktif di {sekolah} pada tahun ajaran {tahun_ajaran}.\n\nSurat keterangan ini dibuat untuk keperluan {keperluan}. Demikian surat keterangan ini dibuat agar dapat dipergunakan sebagaimana mestinya.",
        ],
        'keterangan_pindah' => [
            'label' => 'Surat Keterangan Pindah',
            'code' => 'SKP',
            'student' => true,
            'template' => "Yang bertanda tangan di bawah ini, Kepala {sekolah}, menerangkan bahwa:\n\nNama: {anak}\nNIS: {nis}\nTempat, tanggal lahir: {ttl}\nKelompok terakhir: {kelompok}\nNama orang tua/wali: {wali}\n\ntelah mengikuti kegiatan pembelajaran di {sekolah} dan atas permintaan orang tua/wali dinyatakan pindah dengan alasan {keperluan}.\n\nKami mengucapkan terima kasih atas kepercayaan Ayah/Bunda selama ini. Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.",
        ],
        'rekomendasi' => [
            'label' => 'Surat Rekomendasi',
            'code' => 'SR',
            'student' => true,
            'template' => "Yang bertanda tangan di bawah ini, Kepala {sekolah}, memberikan rekomendasi kepada:\n\nNama: {anak}\nNIS: {nis}\nKelompok: {kelompok}\n\nuntuk keperluan {keperluan}. Selama mengikuti pembelajaran, ananda menunjukkan perkembangan yang baik sesuai tahap usianya.\n\nDemikian surat rekomendasi ini dibuat dengan sebenarnya.",
        ],
        'undangan' => [
            'label' => 'Surat Undangan',
            'code' => 'UND',
            'student' => false,
            'template' => "Dengan hormat,\n\nDalam rangka {keperluan}, kami mengundang Bapak/Ibu untuk hadir pada:\n\nHari/tanggal: \nWaktu: \nTempat: {sekolah}\n\nMengingat pentingnya acara tersebut, kami sangat mengharapkan kehadiran Bapak/Ibu. Atas perhatiannya kami ucapkan terima kasih.",
        ],
        'pemberitahuan' => [
            'label' => 'Surat Pemberitahuan',
            'code' => 'PBT',
            'student' => false,
            'template' => "Dengan hormat,\n\nBersama surat ini kami memberitahukan bahwa {keperluan}.\n\nDemikian pemberitahuan ini kami sampaikan. Atas perhatian dan kerja samanya kami ucapkan terima kasih.",
        ],
        'tugas' => [
            'label' => 'Surat Tugas',
            'code' => 'ST',
            'student' => false,
            'template' => "Yang bertanda tangan di bawah ini, Kepala {sekolah}, menugaskan kepada:\n\nNama: \nJabatan: \n\nuntuk {keperluan}.\n\nDemikian surat tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab.",
        ],
        'lainnya' => [
            'label' => 'Surat Lainnya',
            'code' => 'SRT',
            'student' => false,
            'template' => '',
        ],
    ];

    /** Jenis surat yang boleh diajukan wali dari portal */
    public const REQUESTABLE = ['keterangan_aktif', 'keterangan_pindah', 'rekomendasi'];

    public const INCOMING_TYPES = [
        'dinas' => 'Surat Dinas',
        'undangan' => 'Undangan',
        'pemberitahuan' => 'Pemberitahuan',
        'permohonan' => 'Permohonan',
        'lainnya' => 'Lainnya',
    ];

    public const STATUSES = [
        'draft' => ['Draf', 'slate'],
        'submitted' => ['Menunggu pengesahan', 'amber'],
        'revision' => ['Perlu revisi', 'rose'],
        'issued' => ['Terbit', 'emerald'],
        'received' => ['Diterima', 'sky'],
        'disposed' => ['Didisposisikan', 'violet'],
        'done' => ['Selesai', 'emerald'],
    ];

    // ----------------------------------------------------------- Relations

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(LetterRequest::class, 'letter_request_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function dispositionUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disposed_to');
    }

    public function archive(): MorphOne
    {
        return $this->morphOne(Archive::class, 'source');
    }

    // ------------------------------------------------------------ Helpers

    public function scopeOutgoing($query)
    {
        return $query->where('direction', 'out');
    }

    public function scopeIncoming($query)
    {
        return $query->where('direction', 'in');
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->direction === 'in'
            ? (self::INCOMING_TYPES[$this->type] ?? $this->type)
            : (self::TYPES[$this->type]['label'] ?? $this->type);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? 'slate';
    }

    /** Surat keluar terkunci setelah diajukan atau diterbitkan */
    public function isLocked(): bool
    {
        return $this->direction === 'out' && in_array($this->status, ['submitted', 'issued'], true);
    }

    /** Isi templat surat dengan data anak dan sekolah */
    public static function fillTemplate(string $type, ?Student $student = null, string $purpose = ''): string
    {
        $student?->loadMissing(['classGroup', 'guardians']);
        $year = AcademicYear::current();

        return strtr(self::TYPES[$type]['template'] ?? '', [
            '{sekolah}' => setting('school_full_name', config('app.name')),
            '{anak}' => $student?->name ?? '',
            '{nis}' => $student?->nis ?? '',
            '{ttl}' => $student ? trim(($student->birth_place ? $student->birth_place.', ' : '').tanggal($student->birth_date)) : '',
            '{kelompok}' => $student?->classGroup?->name ?? '-',
            '{wali}' => $student?->primaryGuardian()?->name ?? '-',
            '{tahun_ajaran}' => $year?->name ?? now()->year.'/'.(now()->year + 1),
            '{keperluan}' => $purpose ?: '...',
        ]);
    }

    public function activityLabel(): string
    {
        return ($this->direction === 'in' ? 'Surat masuk: ' : 'Surat keluar: ').$this->subject;
    }
}
