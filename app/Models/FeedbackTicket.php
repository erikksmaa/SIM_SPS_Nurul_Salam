<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tiket saran, pengaduan, atau apresiasi dari website. Hanya peran berizin `pengaduan.lihat`
 * (bawaan: kepala sekolah & admin) yang dapat membacanya.
 */
class FeedbackTicket extends Model
{
    use HasFactory, LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['is_anonymous' => 'boolean', 'responded_at' => 'datetime'];

    /** @var array<string, array{0: string, 1: string, 2: string}> kunci => [label, ikon, warna badge publik] */
    public const CATEGORIES = [
        'saran' => ['Saran', 'lightbulb', 'kuning'],
        'pengaduan' => ['Pengaduan', 'messages-square', 'merah'],
        'apresiasi' => ['Apresiasi', 'thumbs-up', 'hijau'],
    ];

    /** @var array<string, array{0: string, 1: string}> kunci => [label, warna badge back office] */
    public const STATUSES = [
        'baru' => ['Diterima', 'amber'],
        'diproses' => ['Sedang ditindaklanjuti', 'sky'],
        'selesai' => ['Selesai', 'emerald'],
    ];

    /** Huruf tanpa karakter yang mudah tertukar (0/O, 1/I/L). */
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public static function generateCode(): string
    {
        do {
            $code = 'SP-'.collect(range(1, 6))->map(fn () => self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)])->implode('');
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public static function lastDigits(string $phone): string
    {
        return substr(preg_replace('/\D/', '', $phone), -4);
    }

    /** Mencari tiket dari kode + 4 digit akhir nomor HP yang dipakai saat mengirim. */
    public static function findForCheck(string $code, string $last4): ?self
    {
        $ticket = static::where('code', strtoupper(trim($code)))->first();

        return $ticket && hash_equals($ticket->phone_last4, self::lastDigits($last4)) ? $ticket : null;
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category][0] ?? ucfirst($this->category);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? ucfirst($this->status);
    }

    public function getSenderNameAttribute(): string
    {
        return $this->is_anonymous || blank($this->name) ? 'Anonim' : $this->name;
    }

    public function activityLabel(): string
    {
        return 'Saran & pengaduan: '.$this->code;
    }
}
