<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Konten menu Akademik website: katalog kegiatan rutin, materi pembelajaran per kelas,
 * kategori agenda berwarna, dan dokumen sekolah yang bisa diunduh.
 */
return new class extends Migration
{
    /** Kategori agenda bawaan beserta jenis agenda lama yang dipetakan ke sana. */
    private const CATEGORIES = [
        ['Kegiatan Sekolah', '#5c391e', ['kegiatan']],
        ['Kalender Pendidikan', '#3e8ed0', ['pembagian_laporan']],
        ['Libur', '#e2577f', ['libur']],
        ['Parenting', '#7c5cc4', ['pertemuan_wali']],
        ['Outing Class', '#f5b52e', []],
        ['Wisuda', '#d94f9a', []],
    ];

    public function up(): void
    {
        Schema::create('school_programs', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('frequency', 20)->default('harian');      // harian, mingguan, bulanan, tahunan
            $table->text('description')->nullable();
            $table->string('photo')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->index(['is_published', 'frequency', 'sort']);
        });

        Schema::create('learning_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('semester')->default(1);
            $table->string('type', 20)->default('modul');             // atp, modul, rpp, media, video
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('file_path')->nullable();                  // disk privat, diunduh lewat rute yang memeriksa visibilitas
            $table->string('file_name')->nullable();
            $table->string('video_url')->nullable();
            $table->string('visibility', 20)->default('internal');    // publik, wali, internal
            $table->unsignedSmallInteger('sort')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['class_group_id', 'visibility']);
        });

        Schema::create('event_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('color', 7)->default('#5c391e');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::table('events', function (Blueprint $table) {
            $table->foreignId('event_category_id')->nullable()->after('type')->constrained()->nullOnDelete();
        });

        Schema::create('public_documents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category', 60);
            $table->text('description')->nullable();
            $table->string('file_path');
            $table->string('file_name');
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->unsignedInteger('download_count')->default(0);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->index(['is_published', 'category']);
        });

        foreach (self::CATEGORIES as $index => [$name, $color, $types]) {
            $id = DB::table('event_categories')->insertGetId(['name' => $name, 'color' => $color, 'sort' => $index + 1, 'created_at' => now(), 'updated_at' => now()]);
            if ($types) {
                DB::table('events')->whereIn('type', $types)->update(['event_category_id' => $id]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('public_documents');
        Schema::table('events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('event_category_id');
        });
        Schema::dropIfExists('event_categories');
        Schema::dropIfExists('learning_materials');
        Schema::dropIfExists('school_programs');
    }
};
