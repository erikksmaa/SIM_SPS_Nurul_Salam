<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashTransaction extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['date' => 'date'];

    public const CATEGORIES_IN = ['Pembayaran Siswa', 'BOP PAUD', 'Donasi / Infaq', 'Lain-lain'];
    public const CATEGORIES_OUT = ['Honor Pendidik', 'ATK & Bahan Ajar', 'Alat Permainan Edukatif', 'Kegiatan', 'Listrik, Air & Internet', 'Pemeliharaan', 'Konsumsi', 'Lain-lain'];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function activityLabel(): string
    {
        return 'Transaksi kas: '.$this->description;
    }
}
