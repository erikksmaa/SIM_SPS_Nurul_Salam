<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel inti: pengaturan, tahun ajaran, pegawai, kelompok belajar, notifikasi & audit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name', 20);                 // 2026/2027
            $table->unsignedTinyInteger('semester');    // 1 = Ganjil, 2 = Genap
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->unique(['name', 'semester']);
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('nip', 40)->nullable();
            $table->string('position', 60);             // Kepala Sekolah, Guru Kelas, ...
            $table->string('employment_status', 30)->default('Honorer');
            $table->string('gender', 1)->nullable();
            $table->string('birth_place', 80)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('education', 80)->nullable();
            $table->text('address')->nullable();
            $table->date('joined_at')->nullable();
            $table->text('experience')->nullable();
            $table->text('certificates')->nullable();
            $table->text('trainings')->nullable();
            $table->timestamps();
        });

        Schema::create('class_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);                 // Kelompok A
            $table->string('program', 60)->default('SPS');
            $table->unsignedTinyInteger('age_min')->nullable(); // dalam tahun
            $table->unsignedTinyInteger('age_max')->nullable();
            $table->unsignedSmallInteger('capacity')->default(15);
            $table->string('room', 60)->nullable();
            $table->string('color', 20)->default('emerald');
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('homeroom_teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assistant_teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 30);               // created, updated, deleted, login, approved, ...
            $table->nullableMorphs('subject');
            $table->string('description');
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('class_groups');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('academic_years');
        Schema::dropIfExists('settings');
    }
};
