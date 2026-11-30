<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keuangan, komunikasi, dan konten website publik.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();           // PENDAFTARAN, DAFTAR_ULANG, SPP, ...
            $table->string('name');
            $table->bigInteger('default_amount')->default(0);
            $table->boolean('is_monthly')->default(false);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ppdb_registration_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('fee_type_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('period', 7)->nullable();         // 2026-11 untuk SPP
            $table->bigInteger('amount');
            $table->bigInteger('discount')->default(0);
            $table->bigInteger('paid_amount')->default(0);
            $table->date('due_date')->nullable();
            // unpaid, partial, paid, cancelled
            $table->string('status', 20)->default('unpaid')->index();
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 30)->nullable()->unique();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('amount');
            $table->string('method', 20)->default('tunai');  // tunai, transfer
            $table->date('paid_at');
            $table->string('proof_path')->nullable();
            // pending, verified, rejected
            $table->string('status', 20)->default('pending')->index();
            $table->string('note')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('type', 3);                      // in, out
            $table->string('category', 60);
            $table->string('account', 40)->default('Kas Tunai');
            $table->bigInteger('amount');
            $table->string('description');
            $table->string('proof_path')->nullable();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            // semua, orang_tua, pegawai, kelompok
            $table->string('audience', 20)->default('semua');
            $table->foreignId('class_group_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_urgent')->default(false);
            $table->boolean('is_public')->default(false);    // tampil juga di website
            $table->string('attachment')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('announcement_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at');
            $table->unique(['announcement_id', 'user_id']);
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('berita');   // berita, artikel
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 300)->nullable();
            $table->longText('body');
            $table->string('cover')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            // kegiatan, rapat, libur, pertemuan_wali, pembagian_laporan
            $table->string('type', 30)->default('kegiatan');
            $table->dateTime('start_at');
            $table->dateTime('end_at')->nullable();
            $table->string('location')->nullable();
            $table->boolean('is_public')->default(true);
            $table->boolean('is_holiday')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('gallery_photos', function (Blueprint $table) {
            $table->id();
            $table->string('album', 80)->default('Kegiatan');
            $table->string('title');
            $table->string('path')->nullable();
            $table->string('video_url')->nullable();
            $table->string('caption')->nullable();
            $table->date('taken_at')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question');
            $table->text('answer');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('relation')->nullable();         // Wali dari Aisyah (Kelompok B)
            $table->text('content');
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('subject')->nullable();
            $table->text('message');
            $table->string('status', 20)->default('baru');   // baru, dibaca, dibalas
            $table->text('reply')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['inquiries', 'testimonials', 'faqs', 'gallery_photos', 'events', 'posts',
            'announcement_reads', 'announcements', 'cash_transactions', 'payments', 'invoices', 'fee_types'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
