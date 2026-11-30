<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PPDB, peserta didik, keluarga, kesehatan & tumbuh kembang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppdb_periods', function (Blueprint $table) {
            $table->id();
            $table->string('name');                         // PPDB 2027/2028
            $table->string('academic_year', 20);            // 2027/2028
            $table->string('wave', 40)->default('Gelombang 1');
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('quota')->default(30);
            $table->bigInteger('registration_fee')->default(0);
            $table->bigInteger('reenrollment_fee')->default(0);
            $table->unsignedSmallInteger('min_age_months')->default(36);
            $table->unsignedSmallInteger('max_age_months')->default(84);
            $table->text('requirements')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('nis', 20)->nullable()->unique();
            $table->string('nisn', 20)->nullable();
            $table->string('nik', 20)->nullable();
            $table->string('name');
            $table->string('nickname', 60)->nullable();
            $table->string('gender', 1);                    // L / P
            $table->string('birth_place', 80)->nullable();
            $table->date('birth_date');
            $table->string('religion', 20)->default('Islam');
            $table->unsignedTinyInteger('child_order')->nullable();
            $table->text('address')->nullable();
            $table->string('photo')->nullable();
            $table->foreignId('class_group_id')->nullable()->constrained()->nullOnDelete();
            // aktif, cuti, mutasi, lulus, nonaktif
            $table->string('status', 20)->default('aktif')->index();
            $table->date('enrolled_at')->nullable();
            $table->date('left_at')->nullable();
            $table->string('left_reason')->nullable();
            // Kesehatan (akses terbatas)
            $table->string('blood_type', 3)->nullable();
            $table->text('allergies')->nullable();
            $table->text('medical_history')->nullable();
            $table->text('immunizations')->nullable();
            $table->text('special_needs')->nullable();
            $table->text('dietary_notes')->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone', 30)->nullable();
            $table->boolean('photo_consent')->default(false);
            $table->unsignedBigInteger('ppdb_registration_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('relation', 20);                 // ayah, ibu, wali
            $table->string('nik', 20)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('occupation', 80)->nullable();
            $table->string('education', 40)->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });

        Schema::create('guardian_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guardian_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->unique(['guardian_id', 'student_id']);
        });

        Schema::create('student_group_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->date('started_at');
            $table->date('ended_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('growth_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('measured_at');
            $table->decimal('weight', 5, 2)->nullable();            // kg
            $table->decimal('height', 5, 2)->nullable();            // cm
            $table->decimal('head_circumference', 5, 2)->nullable(); // cm
            $table->string('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('health_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->dateTime('occurred_at');
            $table->string('type', 20);                     // sakit, insiden, kecelakaan
            $table->text('description');
            $table->text('action_taken')->nullable();
            $table->text('follow_up')->nullable();
            $table->boolean('guardian_notified')->default(false);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ppdb_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('registration_number', 30)->unique();
            $table->string('access_code', 12);              // untuk cek status oleh calon wali
            $table->foreignId('ppdb_period_id')->constrained()->cascadeOnDelete();
            // draft, submitted, revision, verified, interview, accepted, waitlisted, rejected, reenrolled, converted
            $table->string('status', 20)->default('submitted')->index();
            // Data anak
            $table->string('child_name');
            $table->string('child_nickname', 60)->nullable();
            $table->string('gender', 1);
            $table->string('birth_place', 80);
            $table->date('birth_date');
            $table->string('religion', 20)->default('Islam');
            $table->string('nik', 20)->nullable();
            $table->unsignedTinyInteger('child_order')->nullable();
            $table->text('address');
            $table->text('health_notes')->nullable();
            // Data orang tua
            $table->string('father_name')->nullable();
            $table->string('father_phone', 30)->nullable();
            $table->string('father_occupation', 80)->nullable();
            $table->string('mother_name')->nullable();
            $table->string('mother_phone', 30)->nullable();
            $table->string('mother_occupation', 80)->nullable();
            $table->string('contact_email');
            $table->string('contact_phone', 30);
            $table->string('preferred_group')->nullable();
            // Proses
            $table->text('revision_note')->nullable();
            $table->dateTime('interview_at')->nullable();
            $table->text('interview_note')->nullable();
            $table->text('decision_note')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ppdb_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ppdb_registration_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);                     // akta, kk, foto, ktp_ortu, kia
            $table->string('path');
            $table->string('original_name');
            $table->string('status', 20)->default('pending'); // pending, valid, invalid
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_documents');
        Schema::dropIfExists('ppdb_registrations');
        Schema::dropIfExists('health_incidents');
        Schema::dropIfExists('growth_records');
        Schema::dropIfExists('student_group_histories');
        Schema::dropIfExists('guardian_student');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('students');
        Schema::dropIfExists('ppdb_periods');
    }
};
