<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, LogsActivity, Notifiable;

    public const ROLES = [
        'admin' => 'Administrator',
        'kepsek' => 'Kepala Sekolah',
        'guru' => 'Guru / Pendidik',
        'tu' => 'Staf Tata Usaha',
        'bendahara' => 'Bendahara',
        'wali' => 'Orang Tua / Wali',
    ];

    /** Peran bawaan yang termasuk pegawai sekolah (peran custom buatan admin juga dihitung pegawai) */
    public const STAFF_ROLES = ['admin', 'kepsek', 'guru', 'tu', 'bendahara'];

    protected $fillable = [
        'name', 'email', 'email_verified_at', 'password', 'phone', 'avatar', 'is_active', 'last_login_at', 'work_schedule_id',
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

    // ---------------------------------------------------------------- Peran
    // Hak akses fitur memakai izin (`$user->can('modul.aksi')`, lihat config/hak_akses.php).
    // Pengecekan peran di bawah hanya untuk aturan yang sengaja dikunci di kode:
    // pembatasan data guru/wali dan pemisahan portal orang tua.

    /** Pegawai: punya peran apa pun selain peran portal orang tua. */
    public function isStaff(): bool
    {
        return $this->roles->contains(fn ($role) => $role->name !== 'wali');
    }

    public function isParent(): bool
    {
        return $this->hasRole('wali');
    }

    /**
     * Guru yang datanya dibatasi ke kelompok yang diampu. Peran pimpinan/administrasi bawaan
     * membuka akses semua kelompok; peran custom tidak.
     */
    public function isLimitedToTaughtGroups(): bool
    {
        return $this->hasRole('guru') && ! $this->hasAnyRole('admin', 'kepsek', 'tu', 'bendahara');
    }

    /** Peran utama (untuk dashboard & label): peran pertama menurut config hak_akses.urutan_peran_utama. */
    public function primaryRole(): ?string
    {
        $names = $this->roles->pluck('name');
        $priority = array_flip(config('hak_akses.urutan_peran_utama'));

        return $names->sortBy(fn (string $name) => $priority[$name] ?? count($priority))->first();
    }

    public function getRoleLabelAttribute(): string
    {
        $priority = array_flip(config('hak_akses.urutan_peran_utama'));

        return $this->roles
            ->sortBy(fn ($role) => $priority[$role->name] ?? count($priority))
            ->map(fn ($role) => $role->label ?: (self::ROLES[$role->name] ?? $role->name))
            ->implode(', ') ?: '-';
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar ? Storage::url($this->avatar) : null;
    }

    /** Versi kecil (thumbnail) untuk daftar & avatar; jatuh ke berkas utama bila belum ada. */
    public function getAvatarThumbUrlAttribute(): ?string
    {
        return MediaService::thumbUrl($this->avatar);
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

    /** Pegawai yang wajib presensi: punya peran pegawai selain admin (admin tidak ikut rekap presensi) */
    public function scopeAttendanceRequired($query)
    {
        return $query->whereHas('roles', fn ($q) => $q->whereNotIn('name', ['admin', 'wali']))->where('is_active', true);
    }

    public function scopeStaff($query)
    {
        return $query->whereHas('roles', fn ($q) => $q->where('name', '!=', 'wali'));
    }
}
