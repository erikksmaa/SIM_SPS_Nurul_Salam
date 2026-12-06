<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Konten halaman Profil website: sarana & fasilitas, prestasi, mitra & CSR,
 * serta penempatan pegawai di bagan struktur organisasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('group', 20)->default('fasilitas');       // fasilitas, prasarana, sarana
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('units')->default(1);
            $table->string('condition', 20)->default('baik');        // baik, rusak_ringan, rusak_berat
            $table->string('photo')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->index(['is_published', 'group', 'sort']);
        });

        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->unsignedSmallInteger('year');
            $table->string('level', 20)->default('kecamatan');       // sekolah, kecamatan, kabupaten, provinsi, nasional, internasional
            $table->string('achiever')->nullable();                  // peraih: nama anak/tim/guru/sekolah
            $table->text('description')->nullable();
            $table->string('photo')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->index(['is_published', 'year']);
        });

        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('kind', 100)->nullable();                 // jenis kerja sama
            $table->text('description')->nullable();
            $table->string('logo')->nullable();
            $table->string('period', 60)->nullable();                // mis. "2024 – sekarang"
            $table->string('url')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->index(['is_published', 'sort']);
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->string('org_level', 30)->nullable()->after('trainings');   // pimpinan, pendidik, tenaga_kependidikan; null = dari peran
            $table->unsignedSmallInteger('org_order')->default(0)->after('org_level');
            $table->boolean('show_on_website')->default(true)->after('org_order');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['org_level', 'org_order', 'show_on_website']);
        });

        Schema::dropIfExists('partners');
        Schema::dropIfExists('achievements');
        Schema::dropIfExists('facilities');
    }
};
