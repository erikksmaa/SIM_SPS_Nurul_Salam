<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Presensi, kepegawaian, pembelajaran, perkembangan, buku penghubung, laporan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_group_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->string('status', 1);                    // H, S, I, A
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->boolean('is_late')->default(false);
            $table->string('note')->nullable();
            $table->string('correction_reason')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['student_id', 'date']);
        });

        Schema::create('student_leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->string('type', 1);                      // S = sakit, I = izin
            $table->date('start_date');
            $table->date('end_date');
            $table->text('reason');
            $table->string('attachment')->nullable();
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note')->nullable();
            $table->timestamps();
        });

        Schema::create('staff_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->string('status', 1)->default('H');      // H, S, I, C (cuti), A
            $table->string('note')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'date']);
        });

        Schema::create('staff_leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);                     // izin, sakit, cuti
            $table->date('start_date');
            $table->date('end_date');
            $table->text('reason');
            $table->string('attachment')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('substitute_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('approval_note')->nullable();
            $table->timestamps();
        });

        Schema::create('development_aspects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();           // NAM, FM, KOG, BHS, SE, SENI
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('color', 20)->default('emerald');
            $table->unsignedTinyInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('development_indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('development_aspect_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20)->nullable();
            $table->text('description');
            $table->string('age_group', 20)->nullable();    // 3-4, 4-5, 5-6
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('daily_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('date');
            $table->string('title');
            // bermain, eksplorasi, seni, motorik, karakter, keagamaan, bahasa
            $table->string('category', 20);
            $table->text('description');
            $table->string('photo')->nullable();
            $table->text('reflection')->nullable();         // jurnal & refleksi guru
            $table->text('obstacles')->nullable();
            $table->text('follow_up')->nullable();
            $table->text('home_activity')->nullable();      // saran kegiatan di rumah
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('development_aspect_id')->constrained()->cascadeOnDelete();
            $table->foreignId('development_indicator_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->date('observed_at');
            $table->string('type', 20)->default('anekdot');  // anekdot, checklist, hasil_karya, catatan
            $table->string('level', 3);                     // BB, MB, BSH, BSB
            $table->text('note');
            $table->string('photo')->nullable();
            $table->boolean('in_portfolio')->default(false);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('daily_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('mood', 20)->nullable();         // ceria, biasa, sedih, rewel
            $table->string('meal', 20)->nullable();         // habis, setengah, sedikit, tidak
            $table->string('drink', 20)->nullable();
            $table->string('rest', 20)->nullable();
            $table->string('health', 100)->nullable();
            $table->text('teacher_note')->nullable();
            $table->string('supplies')->nullable();         // perlengkapan yang perlu dibawa
            $table->text('parent_reply')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['student_id', 'date']);
        });

        Schema::create('development_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_group_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            // draft, submitted, revision, approved, published
            $table->string('status', 20)->default('draft')->index();
            $table->json('narratives')->nullable();          // { "NAM": "narasi...", ... }
            $table->json('summary')->nullable();             // rekap kehadiran & pertumbuhan
            $table->text('teacher_note')->nullable();
            $table->text('home_recommendation')->nullable();
            $table->text('revision_note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'academic_year_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('development_reports');
        Schema::dropIfExists('daily_notes');
        Schema::dropIfExists('observations');
        Schema::dropIfExists('daily_activities');
        Schema::dropIfExists('development_indicators');
        Schema::dropIfExists('development_aspects');
        Schema::dropIfExists('staff_leaves');
        Schema::dropIfExists('staff_attendances');
        Schema::dropIfExists('student_leave_requests');
        Schema::dropIfExists('attendances');
    }
};
