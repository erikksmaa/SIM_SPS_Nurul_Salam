<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, LogsActivity, Notifiable;

    public const ROLES = [
        'admin' => 'Administrator',
        'kepsek' => 'Kepala Sekolah',
        'guru' => 'Guru / Pendidik',
        'tu' => 'Staf Tata Usaha',
        'bendahara' => 'Bendahara',
        'wali' => 'Orang Tua / Wali',
    ];

    /** Role yang termasuk pegawai sekolah */
    public const STAFF_ROLES = ['admin', 'kepsek', 'guru', 'tu', 'bendahara'];

    protected $fillable = [
        'name', 'email', 'email_verified_at', 'password', 'role', 'phone', 'avatar', 'is_active', 'last_login_at', 'work_schedule_id',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // ---------------------------------------------------------------- Role

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isStaff(): bool
    {
        return in_array($this->role, self::STAFF_ROLES, true);
    }

    public function isParent(): bool
    {
        return $this->role === 'wali';
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar ? Storage::url($this->avatar) : null;
    }

    public function activityLabel(): string
    {
        return 'Pengguna: '.$this->name;
    }

    // ----------------------------------------------------------- Relations

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function guardian(): HasOne
    {
        return $this->hasOne(Guardian::class);
    }

    /** Kelompok yang diampu sebagai guru utama / pendamping */
    public function teachingGroups()
    {
        return ClassGroup::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->where('homeroom_teacher_id', $this->id)->orWhere('assistant_teacher_id', $this->id));
    }

    /** Anak-anak yang terhubung dengan akun wali ini */
    public function children()
    {
        return Student::query()->whereHas('guardians', fn ($q) => $q->where('user_id', $this->id));
    }

    public function staffLeaves(): HasMany
    {
        return $this->hasMany(StaffLeave::class);
    }

    public function staffAttendances(): HasMany
    {
        return $this->hasMany(StaffAttendance::class);
    }

    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class);
    }

    public function qrCards(): HasMany
    {
        return $this->hasMany(StaffQrCard::class);
    }

    public function activeQrCard(): HasOne
    {
        return $this->hasOne(StaffQrCard::class)->whereNull('revoked_at')->latestOfMany('issued_at');
    }

    /** Pegawai yang wajib presensi (admin tidak ikut rekap presensi) */
    public function scopeAttendanceRequired($query)
    {
        return $query->whereIn('role', array_diff(self::STAFF_ROLES, ['admin']))->where('is_active', true);
    }

    public function scopeStaff($query)
    {
        return $query->whereIn('role', self::STAFF_ROLES);
    }

    public function scopeRole($query, string ...$roles)
    {
        return $query->whereIn('role', $roles);
    }
}
