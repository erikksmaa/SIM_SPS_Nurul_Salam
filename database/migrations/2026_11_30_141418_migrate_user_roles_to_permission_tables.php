<?php

use App\Models\User;
use App\Services\AccessSyncService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Memindahkan hak akses dari kolom users.role ke matriks peran × izin (spatie/laravel-permission):
 * 1. kolom label/deskripsi/bawaan pada tabel roles,
 * 2. memasang peran bawaan & izin dari config/hak_akses.php (pemetaan aturan lama),
 * 3. memberi setiap pengguna perannya yang lama,
 * 4. menghapus kolom users.role (satu sumber kebenaran).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->string('label', 80)->nullable()->after('name');
            $table->text('description')->nullable()->after('label');
            $table->boolean('is_system')->default(false)->after('description');
        });

        app(AccessSyncService::class)->sync();

        $roleIds = DB::table('roles')->pluck('id', 'name');
        $morphClass = (new User)->getMorphClass();

        DB::table('users')->select(['id', 'role'])->orderBy('id')->chunk(500, function ($users) use ($roleIds, $morphClass) {
            $rows = $users->filter(fn ($user) => isset($roleIds[$user->role]))->map(fn ($user) => [
                'role_id' => $roleIds[$user->role],
                'model_type' => $morphClass,
                'model_id' => $user->id,
            ])->values()->all();

            DB::table('model_has_roles')->insertOrIgnore($rows);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn('role');
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('wali')->after('email')->index();
        });

        // Kembalikan satu peran per pengguna: peran utama menurut urutan prioritas, lalu peran lain.
        $priority = array_flip([...config('hak_akses.urutan_peran_utama'), 'wali']);
        $morphClass = (new User)->getMorphClass();

        DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', $morphClass)
            ->get(['model_has_roles.model_id', 'roles.name'])
            ->groupBy('model_id')
            ->each(function ($roles, $userId) use ($priority) {
                $primary = $roles->pluck('name')->sortBy(fn ($name) => $priority[$name] ?? 99)->first();
                DB::table('users')->where('id', $userId)->update(['role' => array_key_exists($primary, $priority) ? $primary : 'tu']);
            });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn(['label', 'description', 'is_system']);
        });
    }
};
