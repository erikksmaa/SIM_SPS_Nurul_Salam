<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Pengaturan "Fasilitas" (teks, satu baris per fasilitas) dipindah ke tabel facilities.
 * Rollback mengembalikan daftar nama ke pengaturan.
 */
return new class extends Migration
{
    public function up(): void
    {
        $lines = array_values(array_filter(array_map('trim', explode("\n", (string) DB::table('settings')->where('key', 'facilities')->value('value')))));

        foreach ($lines as $index => $name) {
            DB::table('facilities')->insert([
                'name' => mb_substr($name, 0, 255),
                'group' => 'fasilitas',
                'sort' => $index + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('settings')->where('key', 'facilities')->delete();
        Cache::forget('settings.all');
    }

    public function down(): void
    {
        $names = DB::table('facilities')->orderBy('sort')->pluck('name')->implode("\n");

        if ($names !== '') {
            DB::table('settings')->updateOrInsert(['key' => 'facilities'], ['value' => $names, 'updated_at' => now()]);
        }

        Cache::forget('settings.all');
    }
};
