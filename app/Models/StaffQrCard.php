<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Kartu QR pribadi pegawai (mode cadangan untuk pegawai tanpa smartphone).
 *
 * Isi QR: "SPSKARTU:{id}:{token}", token = HMAC(APP_KEY, id|salt).
 * Database hanya menyimpan hash token + salt, sehingga kebocoran database saja
 * tidak cukup untuk memalsukan kartu, tetapi server tetap bisa mencetak ulang.
 */
class StaffQrCard extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['token_hash', 'salt'];

    protected $casts = ['issued_at' => 'datetime', 'revoked_at' => 'datetime'];

    public const PREFIX = 'SPSKARTU';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive($query)
    {
        return $query->whereNull('revoked_at');
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null;
    }

    /** Terbitkan kartu baru; kartu lama milik pegawai yang sama otomatis dicabut. */
    public static function issueFor(User $user): self
    {
        static::where('user_id', $user->id)->active()->update(['revoked_at' => now()]);

        $card = static::create([
            'user_id' => $user->id,
            'token_hash' => '',
            'salt' => Str::random(40),
            'issued_at' => now(),
            'issued_by' => auth()->id(),
        ]);
        $card->forceFill(['token_hash' => hash('sha256', $card->token())])->save();

        return $card;
    }

    public function revoke(): void
    {
        $this->forceFill(['revoked_at' => now()])->save();
    }

    public function token(): string
    {
        return substr(hash_hmac('sha256', $this->id.'|'.$this->salt, (string) config('app.key')), 0, 40);
    }

    public function payload(): string
    {
        return self::PREFIX.':'.$this->id.':'.$this->token();
    }

    /**
     * Mencari kartu dari isi QR. Mengembalikan null bila format salah atau token tidak cocok.
     * Kartu yang sudah dicabut tetap dikembalikan agar pemanggil bisa memberi pesan yang tepat (cek isActive()).
     */
    public static function findByPayload(string $payload): ?self
    {
        $parts = explode(':', trim($payload));

        if (count($parts) !== 3 || $parts[0] !== self::PREFIX || ! ctype_digit($parts[1])) {
            return null;
        }

        $card = static::with('user')->find((int) $parts[1]);

        if (! $card || ! hash_equals($card->token_hash, hash('sha256', $parts[2]))) {
            return null;
        }

        return $card;
    }
}
