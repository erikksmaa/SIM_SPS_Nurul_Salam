<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Student extends Model
{
    use LogsActivity, SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'birth_date' => 'date',
        'enrolled_at' => 'date',
        'left_at' => 'date',
        'photo_consent' => 'boolean',
    ];

    public const STATUSES = [
        'aktif' => 'Aktif',
        'cuti' => 'Cuti',
        'mutasi' => 'Mutasi',
        'lulus' => 'Lulus',
        'nonaktif' => 'Nonaktif',
    ];

    public const RELIGIONS = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];

    // ----------------------------------------------------------- Relations

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class)->withPivot('is_primary');
    }

    public function groupHistories(): HasMany
    {
        return $this->hasMany(StudentGroupHistory::class)->latest('started_at');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function growthRecords(): HasMany
    {
        return $this->hasMany(GrowthRecord::class)->orderBy('measured_at');
    }

    public function healthIncidents(): HasMany
    {
        return $this->hasMany(HealthIncident::class)->latest('occurred_at');
    }

    public function observations(): HasMany
    {
        return $this->hasMany(Observation::class)->latest('observed_at');
    }

    public function dailyNotes(): HasMany
    {
        return $this->hasMany(DailyNote::class)->latest('date');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(DevelopmentReport::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest();
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(StudentLeaveRequest::class)->latest();
    }

    // ------------------------------------------------------------ Helpers

    public function scopeActive($query)
    {
        return $query->where('status', 'aktif');
    }

    public function scopeSearch($query, ?string $term)
    {
        return $query->when($term, fn ($q) => $q->where(fn ($q) => $q
            ->where('name', 'like', "%{$term}%")
            ->orWhere('nickname', 'like', "%{$term}%")
            ->orWhere('nis', 'like', "%{$term}%")));
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo ? Storage::url($this->photo) : null;
    }

    /** Versi kecil (thumbnail) untuk daftar & avatar; jatuh ke berkas utama bila belum ada. */
    public function getPhotoThumbUrlAttribute(): ?string
    {
        return MediaService::thumbUrl($this->photo);
    }

    public function getAgeAttribute(): string
    {
        return umur($this->birth_date);
    }

    public function getGenderLabelAttribute(): string
    {
        return $this->gender === 'L' ? 'Laki-laki' : 'Perempuan';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function primaryGuardian(): ?Guardian
    {
        return $this->guardians->firstWhere('pivot.is_primary', true) ?? $this->guardians->first();
    }

    /**
     * Apakah user boleh melihat data anak ini. Pembatasan data dikunci di kode: wali hanya anaknya,
     * guru hanya kelompok yang diampu; pegawai lain sesuai izin peserta_didik.lihat.
     */
    public function isAccessibleBy(User $user): bool
    {
        return match (true) {
            $user->isParent() => $this->guardians()->where('user_id', $user->id)->exists(),
            $user->isLimitedToTaughtGroups() => (bool) $this->classGroup?->isTaughtBy($user),
            default => $user->can('peserta_didik.lihat'),
        };
    }

    public function activityLabel(): string
    {
        return 'Peserta didik: '.$this->name;
    }
}
