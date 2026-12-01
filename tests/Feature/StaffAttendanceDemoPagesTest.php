<?php

namespace Tests\Feature;

use App\Models\AttendanceKiosk;
use App\Models\User;
use Database\Seeders\CoreSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Semua halaman presensi pegawai tampil tanpa galat dengan data demo, untuk setiap peran. */
class StaffAttendanceDemoPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_attendance_pages_render_with_demo_data_for_every_role(): void
    {
        $this->seed([CoreSeeder::class, DemoSeeder::class]);

        $pages = [
            'admin@sps.test' => ['dashboard', 'staff.kiosks', 'staff.schedules', 'admin.settings'],
            'kepsek@sps.test' => ['dashboard', 'staff.attendance', 'staff.my-attendance'],
            'tu@sps.test' => ['dashboard', 'staff.attendance', 'staff.kiosks', 'staff.schedules', 'staff.cards', 'staff.my-attendance', 'staff.index', 'exports.index'],
            'guru@sps.test' => ['dashboard', 'staff.my-attendance', 'staff.scan'],
            'bendahara@sps.test' => ['dashboard', 'staff.my-attendance'],
        ];

        foreach ($pages as $email => $routes) {
            $user = User::where('email', $email)->sole();
            foreach ($routes as $route) {
                $this->actingAs($user)->get(route($route))->assertOk();
            }
        }

        $tu = User::where('email', 'tu@sps.test')->sole();
        $this->actingAs($tu)->get(route('staff.cards.print', ['pegawai' => User::attendanceRequired()->pluck('id')->all()]))->assertOk()->assertSee('SPSKARTU:', false);
        $this->actingAs($tu)->get(route('exports.download', ['type' => 'staff-attendance']))->assertOk();
        $this->actingAs($tu)->get(route('staff.attendance', ['bulan' => now()->subMonth()->format('Y-m')]))->assertOk();

        $kiosk = AttendanceKiosk::firstOrFail();
        $device = $kiosk->bindDevice();
        $this->withCookie($kiosk->cookieName(), $device)->get(route('kiosk.show', $kiosk))->assertOk()->assertSee('Presensi terakhir hari ini');
    }
}
