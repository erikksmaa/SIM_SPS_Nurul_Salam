<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffAttendance extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
        'late_minutes' => 'integer',
        'early_leave_minutes' => 'integer',
        'no_check_out' => 'boolean',
        'is_manual' => 'boolean',
        'check_in_lat' => 'float',
        'check_in_lng' => 'float',
        'check_out_lat' => 'float',
        'check_out_lng' => 'float',
    ];

    public const STATUSES = [
        'H' => ['Hadir', 'emerald'],
        'I' => ['Izin', 'sky'],
        'S' => ['Sakit', 'amber'],
        'C' => ['Cuti', 'sky'],
        'A' => ['Tanpa keterangan', 'rose'],
    ];

    public const METHODS = [
        'qr_kiosk' => 'QR kios',
        'qr_card' => 'Kartu QR',
        'manual' => 'Manual',
        'dashboard' => 'Dashboard',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function checkInKiosk(): BelongsTo
    {
        return $this->belongsTo(AttendanceKiosk::class, 'check_in_kiosk_id');
    }

    public function checkOutKiosk(): BelongsTo
    {
        return $this->belongsTo(AttendanceKiosk::class, 'check_out_kiosk_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public static function methodLabel(?string $method): string
    {
        return self::METHODS[$method] ?? '—';
    }

    /** Jam dalam format 07.12 */
    public static function clock(?string $time): string
    {
        return $time ? str_replace(':', '.', substr($time, 0, 5)) : '—';
    }

    public function mapUrl(string $prefix = 'check_in'): ?string
    {
        $lat = $this->{$prefix.'_lat'};
        $lng = $this->{$prefix.'_lng'};

        return $lat !== null && $lng !== null ? "https://www.google.com/maps?q={$lat},{$lng}" : null;
    }

    public function activityLabel(): string
    {
        return 'Presensi '.$this->user?->name.' '.tanggal($this->date, 'd M Y');
    }
}
