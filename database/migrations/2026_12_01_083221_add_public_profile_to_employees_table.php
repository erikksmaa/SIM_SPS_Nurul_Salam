<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Profil publik pegawai untuk halaman Guru & staf website — terpisah dari data kepegawaian internal
 * (NIP, tanggal lahir, alamat, sertifikat & pelatihan internal tidak pernah tampil di website).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('public_photo')->nullable()->after('show_on_website');
            $table->text('public_bio')->nullable()->after('public_photo');
            $table->json('public_education')->nullable()->after('public_bio');
            $table->json('public_certifications')->nullable()->after('public_education');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['public_photo', 'public_bio', 'public_education', 'public_certifications']);
        });
    }
};
