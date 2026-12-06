<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Saran & pengaduan dari website. Pengirim mendapat kode tiket; status dicek dengan kode + 4 digit akhir HP.
 * Pengirim anonim: nomor HP lengkap tidak disimpan, hanya 4 digit akhir untuk verifikasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->string('category', 20);                  // saran, pengaduan, apresiasi
            $table->boolean('is_anonymous')->default(false);
            $table->string('name', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('phone_last4', 4);
            $table->string('email', 100)->nullable();
            $table->text('message');
            $table->string('attachment')->nullable();        // disk privat
            $table->string('status', 20)->default('baru');   // baru, diproses, selesai
            $table->text('response')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->foreignId('responded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_tickets');
    }
};
