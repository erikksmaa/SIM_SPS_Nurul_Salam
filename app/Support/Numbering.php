<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Penomoran otomatis: NIS, nomor pendaftaran, tagihan, kuitansi.
 * Format dapat diubah dari Pengaturan (setting) tanpa mengubah kode.
 */
class Numbering
{
    /**
     * @param  string  $table  tabel sumber
     * @param  string  $column  kolom nomor
     * @param  string  $prefix  awalan unik, mis. "INV/2026/11/"
     * @param  int  $pad  panjang nomor urut
     */
    public static function next(string $table, string $column, string $prefix, int $pad = 4): string
    {
        $last = DB::table($table)
            ->where($column, 'like', $prefix.'%')
            ->orderByDesc($column)
            ->value($column);

        $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, $pad, '0', STR_PAD_LEFT);
    }

    /** NIS: {tahun masuk}{urut 4 digit}, contoh 20260001 */
    public static function nis(): string
    {
        return static::next('students', 'nis', setting('nis_prefix', now()->format('Y')));
    }

    /** PPDB-2026-0001 */
    public static function registration(): string
    {
        return static::next('ppdb_registrations', 'registration_number', 'PPDB-'.now()->format('Y').'-');
    }

    /** INV/2026/11/0001 */
    public static function invoice(): string
    {
        return static::next('invoices', 'number', setting('invoice_prefix', 'INV').'/'.now()->format('Y/m').'/');
    }

    /** KW/2026/11/0001 */
    public static function receipt(): string
    {
        return static::next('payments', 'receipt_number', setting('receipt_prefix', 'KW').'/'.now()->format('Y/m').'/');
    }

    /**
     * Nomor surat keluar, urut per tahun: 001/SKA/SPS-NS/XI/2026.
     * Kode instansi dapat diubah dari Pengaturan (letter_code).
     */
    public static function letter(string $typeCode): string
    {
        $year = now()->format('Y');
        $last = DB::table('letters')
            ->where('direction', 'out')
            ->where('number', 'like', '%/'.$year)
            ->pluck('number')
            ->map(fn ($n) => (int) strtok($n, '/'))
            ->max();

        $roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][now()->month - 1];

        return str_pad((string) (($last ?? 0) + 1), 3, '0', STR_PAD_LEFT)
            .'/'.$typeCode.'/'.setting('letter_code', 'SPS-NS').'/'.$roman.'/'.$year;
    }

    /** Nomor agenda surat masuk: SM/2026/0001 */
    public static function incomingLetter(): string
    {
        return static::next('letters', 'number', 'SM/'.now()->format('Y').'/');
    }
}
