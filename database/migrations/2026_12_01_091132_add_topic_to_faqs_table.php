<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Topik FAQ agar halaman Pertanyaan umum bisa dikelompokkan. FAQ lama ditebak topiknya dari isi pertanyaan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faqs', function (Blueprint $table) {
            $table->string('topic', 60)->default('Umum')->after('id');
        });

        $guesses = [
            'Pendaftaran' => ['%daftar%', '%usia%', '%ppdb%'],
            'Biaya & pembayaran' => ['%bayar%', '%biaya%', '%spp%'],
            'Portal orang tua' => ['%orang tua%', '%portal%', '%memantau%'],
            'Kegiatan belajar' => ['%jam%', '%kegiatan%', '%belajar%'],
        ];
        foreach ($guesses as $topic => $patterns) {
            DB::table('faqs')->where('topic', 'Umum')
                ->where(fn ($query) => collect($patterns)->each(fn ($pattern) => $query->orWhere('question', 'like', $pattern)))
                ->update(['topic' => $topic]);
        }
    }

    public function down(): void
    {
        Schema::table('faqs', function (Blueprint $table) {
            $table->dropColumn('topic');
        });
    }
};
