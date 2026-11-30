<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Presensi pegawai dengan QR: kios, kartu QR pribadi, jam kerja,
 * dan kolom tambahan pada staff_attendances (data & kolom lama tetap).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->json('days');                                // hari ISO: 1 = Senin … 7 = Minggu
            $table->time('check_in_start');                      // presensi datang mulai dibuka
            $table->time('check_in_time');                       // jam masuk
            $table->unsignedSmallInteger('late_tolerance_minutes')->default(0);
            $table->time('check_out_time');                      // jam pulang
            $table->unsignedSmallInteger('min_work_minutes')->default(0);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('attendance_kiosks', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('location', 120)->nullable();
            $table->text('secret');                              // terenkripsi (cast encrypted)
            $table->string('device_token_hash', 64)->nullable(); // mengunci kios ke satu perangkat
            $table->string('activation_token_hash', 64)->nullable()->index();
            $table->timestamp('activation_expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('staff_qr_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64);
            $table->string('salt', 64);
            $table->timestamp('issued_at');
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'revoked_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('work_schedule_id')->nullable()->after('role')->constrained()->nullOnDelete();
        });

        Schema::table('staff_attendances', function (Blueprint $table) {
            // qr_kiosk, qr_card, manual, dashboard
            $table->string('check_in_method', 20)->nullable()->after('check_out');
            $table->string('check_out_method', 20)->nullable()->after('check_in_method');
            $table->foreignId('check_in_kiosk_id')->nullable()->after('check_out_method')->constrained('attendance_kiosks')->nullOnDelete();
            $table->foreignId('check_out_kiosk_id')->nullable()->after('check_in_kiosk_id')->constrained('attendance_kiosks')->nullOnDelete();
            $table->unsignedSmallInteger('late_minutes')->default(0)->after('check_out_kiosk_id');
            $table->unsignedSmallInteger('early_leave_minutes')->default(0)->after('late_minutes');
            $table->string('early_leave_reason')->nullable()->after('early_leave_minutes');
            $table->boolean('no_check_out')->default(false)->after('early_leave_reason');
            foreach (['check_in', 'check_out'] as $prefix) {
                $table->decimal($prefix.'_lat', 10, 7)->nullable();
                $table->decimal($prefix.'_lng', 10, 7)->nullable();
                $table->unsignedInteger($prefix.'_accuracy')->nullable();   // meter
                $table->unsignedInteger($prefix.'_distance')->nullable();   // meter dari sekolah
            }
            $table->string('user_agent')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->boolean('is_manual')->default(false);
            $table->string('manual_reason')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
        });

        DB::table('work_schedules')->insert([
            'name' => 'Jam kerja umum',
            'days' => json_encode([1, 2, 3, 4, 5, 6]),
            'check_in_start' => '06:30:00',
            'check_in_time' => '07:15:00',
            'late_tolerance_minutes' => 10,
            'check_out_time' => '11:30:00',
            'min_work_minutes' => 240,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('staff_attendances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('check_in_kiosk_id');
            $table->dropConstrainedForeignId('check_out_kiosk_id');
            $table->dropConstrainedForeignId('recorded_by');
            $table->dropColumn([
                'check_in_method', 'check_out_method', 'late_minutes', 'early_leave_minutes', 'early_leave_reason', 'no_check_out',
                'check_in_lat', 'check_in_lng', 'check_in_accuracy', 'check_in_distance',
                'check_out_lat', 'check_out_lng', 'check_out_accuracy', 'check_out_distance',
                'user_agent', 'ip_address', 'is_manual', 'manual_reason',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('work_schedule_id');
        });

        Schema::dropIfExists('staff_qr_cards');
        Schema::dropIfExists('attendance_kiosks');
        Schema::dropIfExists('work_schedules');
    }
};
