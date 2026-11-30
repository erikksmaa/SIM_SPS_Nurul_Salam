<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2: surat & dokumen, arsip digital, jadwal harian, perencanaan pembelajaran,
 * rencana anggaran (RAPBS), dan pesan pribadi guru–wali.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------------------------------------------------------- Modul 20 — Surat & dokumen
        Schema::create('letter_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->string('type', 40);                      // keterangan_aktif, keterangan_pindah, rekomendasi
            $table->string('purpose');
            // pending, processing, done, rejected
            $table->string('status', 20)->default('pending')->index();
            $table->string('response_note')->nullable();
            $table->timestamps();
        });

        Schema::create('letters', function (Blueprint $table) {
            $table->id();
            $table->string('direction', 3)->default('out')->index();   // out = keluar, in = masuk
            $table->string('number', 60)->nullable()->unique();         // nomor surat keluar / nomor agenda surat masuk
            $table->string('reference_number', 80)->nullable();         // nomor dari pengirim (surat masuk)
            $table->string('type', 40);
            $table->string('subject');
            $table->string('counterpart')->nullable();                  // tujuan (keluar) / pengirim (masuk)
            $table->date('letter_date');
            $table->date('received_at')->nullable();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('letter_request_id')->nullable()->constrained()->nullOnDelete();
            $table->longText('body')->nullable();
            $table->string('attachment')->nullable();
            // keluar: draft, submitted, revision, issued · masuk: received, disposed, done
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('disposed_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('disposition_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('review_note')->nullable();
            $table->timestamps();
        });

        // ---------------------------------------------------------- Modul 21 — Arsip digital
        Schema::create('archives', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category', 30)->index();
            $table->text('description')->nullable();
            $table->date('document_date')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            // semua_pegawai, pimpinan, keuangan
            $table->string('access', 20)->default('semua_pegawai');
            $table->nullableMorphs('source');                           // sumber otomatis, mis. surat
            $table->string('tags')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // ---------------------------------------------------------- Modul 08 — Jadwal harian per ruang
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_group_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('room', 60);
            $table->unsignedTinyInteger('day_of_week');                 // 1 = Senin … 6 = Sabtu
            $table->time('start_time');
            $table->time('end_time');
            $table->string('title');
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['day_of_week', 'room']);
        });

        // ---------------------------------------------------------- Modul 10 — RPPM / RPPH
        Schema::create('lesson_plans', function (Blueprint $table) {
            $table->id();
            $table->string('type', 5);                                  // rppm (mingguan), rpph (harian)
            $table->foreignId('parent_id')->nullable()->constrained('lesson_plans')->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('class_group_id')->nullable()->constrained()->nullOnDelete();
            $table->string('theme');
            $table->string('sub_theme')->nullable();
            $table->unsignedTinyInteger('week_number')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->text('objectives')->nullable();
            $table->json('indicator_ids')->nullable();
            $table->text('opening')->nullable();
            $table->text('core')->nullable();
            $table->text('closing')->nullable();
            $table->text('materials')->nullable();
            $table->text('assessment')->nullable();
            $table->boolean('is_template')->default(false);
            // draft, submitted, revision, approved
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note')->nullable();
            $table->timestamps();
        });

        // ---------------------------------------------------------- Modul 17 — RAPBS & realisasi
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('period_start');
            $table->date('period_end');
            // draft, submitted, approved
            $table->string('status', 20)->default('draft');
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('budget_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_id')->constrained()->cascadeOnDelete();
            $table->string('type', 3);                                  // in, out
            $table->string('category', 60);
            $table->string('description');
            $table->bigInteger('amount');
            $table->timestamps();
        });

        // ---------------------------------------------------------- Modul 18 — Pesan guru–wali
        Schema::create('message_threads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_thread_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->string('attachment')->nullable();
            $table->timestamps();
        });

        Schema::create('message_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_thread_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('last_read_at');
            $table->unique(['message_thread_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_reads');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('message_threads');
        Schema::dropIfExists('budget_items');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('lesson_plans');
        Schema::dropIfExists('schedules');
        Schema::dropIfExists('archives');
        Schema::dropIfExists('letters');
        Schema::dropIfExists('letter_requests');
    }
};
