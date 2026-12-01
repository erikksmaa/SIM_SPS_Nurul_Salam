<?php

namespace Tests\Feature;

use App\Livewire\Admin\Roles;
use App\Livewire\Admin\Users;
use App\Livewire\Dashboard;
use App\Livewire\Finance\Budgets;
use App\Models\ActivityLog;
use App\Models\Budget;
use App\Models\Role;
use App\Models\User;
use App\Support\Menu;
use Database\Seeders\CoreSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Tests\TestCase;

/** Halaman Peran & Hak Akses, peran ganda, dan aturan yang dikunci di kode. */
class RolesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CoreSeeder::class, DemoSeeder::class]);
        $this->admin = User::where('email', 'admin@sps.test')->sole();
    }

    private function role(string $name): Role
    {
        return Role::where('name', $name)->sole();
    }

    /**
     * @return list<string>
     */
    private function menuLabels(User $user): array
    {
        return collect(Menu::for($user->fresh()))->flatten(1)->pluck(0)->all();
    }

    public function test_only_users_with_hak_akses_permission_can_open_the_page(): void
    {
        $this->actingAs($this->admin)->get(route('admin.roles'))->assertOk()->assertSee('Aturan yang dikunci');

        foreach (['tu', 'kepsek', 'wali'] as $role) {
            $this->actingAs(User::where('email', "{$role}@sps.test")->sole())->get(route('admin.roles'))->assertForbidden();
        }
    }

    public function test_built_in_roles_are_installed_with_mapped_permissions(): void
    {
        $this->assertTrue($this->role('admin')->is_system);
        $this->assertTrue($this->role('tu')->hasPermissionTo('ppdb.kelola'));
        $this->assertTrue($this->role('kepsek')->hasPermissionTo('ppdb.setujui'));
        $this->assertFalse($this->role('tu')->hasPermissionTo('ppdb.setujui'));
        $this->assertSame(0, $this->role('wali')->permissions()->count());
    }

    public function test_custom_role_controls_menu_and_routes(): void
    {
        $component = Livewire::actingAs($this->admin)->test(Roles::class)
            ->call('create')
            ->set('form.label', 'Pembina Ekskul')
            ->call('saveRole')
            ->assertHasNoErrors();

        $role = Role::where('label', 'Pembina Ekskul')->sole();
        $this->assertFalse($role->is_system);

        $component->set('matrix.kegiatan:lihat', true)
            ->set('matrix.observasi:lihat', true)
            ->call('savePermissions')
            ->assertHasNoErrors();

        $coach = User::factory()->role($role->name)->create();

        $this->assertContains('Kegiatan & Jurnal', $this->menuLabels($coach));
        $this->assertNotContains('Data Pegawai', $this->menuLabels($coach));
        $this->actingAs($coach)->get(route('learning.activities'))->assertOk();
        $this->actingAs($coach)->get(route('staff.index'))->assertForbidden();
    }

    public function test_toggle_module_checks_and_unchecks_every_action(): void
    {
        $component = Livewire::actingAs($this->admin)->test(Roles::class)
            ->call('selectRole', $this->role('guru')->id)
            ->call('toggleModule', 'ppdb');

        foreach (['lihat', 'kelola', 'setujui', 'ekspor'] as $action) {
            $this->assertTrue($component->get("matrix.ppdb:{$action}"));
        }

        $component->call('toggleModule', 'ppdb');
        $this->assertFalse($component->get('matrix.ppdb:lihat'));
    }

    public function test_copying_a_role_copies_its_permissions_but_wali_cannot_be_copied(): void
    {
        Livewire::actingAs($this->admin)->test(Roles::class)
            ->call('create', $this->role('tu')->id)
            ->set('form.label', 'TU Cadangan')
            ->call('saveRole')
            ->assertHasNoErrors();

        $copy = Role::where('label', 'TU Cadangan')->sole();
        $this->assertEqualsCanonicalizing(
            $this->role('tu')->permissions->pluck('name')->all(),
            $copy->permissions->pluck('name')->all(),
        );

        Livewire::actingAs($this->admin)->test(Roles::class)
            ->call('create', $this->role('wali')->id)
            ->set('form.label', 'Wali Cadangan')
            ->call('saveRole')
            ->assertHasErrors('form.label');
        $this->assertDatabaseMissing('roles', ['label' => 'Wali Cadangan']);
    }

    public function test_built_in_roles_cannot_be_deleted_but_custom_roles_can(): void
    {
        Livewire::actingAs($this->admin)->test(Roles::class)
            ->call('deleteRole', $this->role('bendahara')->id)
            ->assertHasErrors('role');
        $this->assertDatabaseHas('roles', ['name' => 'bendahara']);

        $custom = Role::create(['name' => 'relawan', 'guard_name' => 'web', 'label' => 'Relawan']);
        $volunteer = User::factory()->role('relawan')->create();

        Livewire::actingAs($this->admin)->test(Roles::class)->call('deleteRole', $custom->id)->assertHasNoErrors();

        $this->assertModelMissing($custom);
        $this->assertSame([], $volunteer->fresh()->getRoleNames()->all());
    }

    public function test_wali_role_has_no_matrix_and_cannot_be_combined_with_staff_roles(): void
    {
        Livewire::actingAs($this->admin)->test(Roles::class)
            ->call('selectRole', $this->role('wali')->id)
            ->assertSee('hanya untuk Portal Orang Tua')
            ->set('matrix.ppdb:lihat', true)
            ->call('savePermissions')
            ->assertHasErrors('role');
        $this->assertSame(0, $this->role('wali')->permissions()->count());

        $parent = User::where('email', 'wali@sps.test')->sole();
        Livewire::actingAs($this->admin)->test(Users::class)
            ->call('edit', $parent->id)
            ->set('form.roles', ['wali', 'guru'])
            ->call('save')
            ->assertHasErrors('form.roles');
        $this->assertSame(['wali'], $parent->fresh()->getRoleNames()->all());
    }

    public function test_admin_cannot_revoke_user_or_access_management_from_themselves(): void
    {
        Livewire::actingAs($this->admin)->test(Roles::class)
            ->call('selectRole', $this->role('admin')->id)
            ->set('matrix.hak_akses:kelola', false)
            ->call('savePermissions')
            ->assertHasErrors('role');
        $this->assertTrue($this->role('admin')->hasPermissionTo('hak_akses.kelola'));

        Livewire::actingAs($this->admin)->test(Users::class)
            ->call('edit', $this->admin->id)
            ->set('form.roles', ['tu'])
            ->call('save')
            ->assertHasErrors('form.roles');
        $this->assertTrue($this->admin->fresh()->hasRole('admin'));
    }

    public function test_admin_may_drop_admin_role_when_another_role_still_grants_management(): void
    {
        $manager = Role::create(['name' => 'pengelola', 'guard_name' => 'web', 'label' => 'Pengelola Sistem']);
        $manager->syncPermissions(config('hak_akses.izin_terkunci_diri_sendiri'));
        $this->admin->assignRole('pengelola');

        Livewire::actingAs($this->admin)->test(Users::class)
            ->call('edit', $this->admin->id)
            ->set('form.roles', ['pengelola'])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(['pengelola'], $this->admin->fresh()->getRoleNames()->all());
    }

    public function test_user_with_multiple_roles_gets_union_of_menus_but_single_role_dashboard(): void
    {
        $staff = User::factory()->role('tu', 'bendahara')->create();

        $menu = $this->menuLabels($staff);
        $this->assertContains('PPDB', $menu);
        $this->assertContains('Verifikasi Pembayaran', $menu);
        $this->actingAs($staff)->get(route('finance.payments'))->assertOk();
        $this->actingAs($staff)->get(route('ppdb.registrations'))->assertOk();

        $this->assertSame('tu', $staff->primaryRole());
        Livewire::actingAs($staff)->test(Dashboard::class)
            ->assertViewHas('tu')
            ->assertViewMissing('finance');
    }

    public function test_permission_and_role_changes_are_audited_with_old_and_new_values(): void
    {
        Livewire::actingAs($this->admin)->test(Roles::class)
            ->call('selectRole', $this->role('bendahara')->id)
            ->set('matrix.ppdb:lihat', true)
            ->call('savePermissions');

        $log = ActivityLog::where('subject_type', $this->role('bendahara')->getMorphClass())->latest('id')->firstOrFail();
        $this->assertContains('ppdb.lihat', $log->properties['ditambah']);
        $this->assertNotContains('ppdb.lihat', $log->properties['old']['izin']);
        $this->assertContains('ppdb.lihat', $log->properties['new']['izin']);

        $teacher = User::where('email', 'guru2@sps.test')->sole();
        Livewire::actingAs($this->admin)->test(Users::class)
            ->call('edit', $teacher->id)
            ->set('form.roles', ['guru', 'tu'])
            ->call('save')
            ->assertHasNoErrors();

        $userLog = ActivityLog::where('subject_type', $teacher->getMorphClass())->where('subject_id', $teacher->id)->latest('id')->firstOrFail();
        $this->assertSame(['guru'], $userLog->properties['old']['peran']);
        $this->assertSame(['guru', 'tu'], $userLog->properties['new']['peran']);
    }

    public function test_budget_creator_cannot_approve_own_budget(): void
    {
        $headmaster = User::where('email', 'kepsek@sps.test')->sole();
        $budget = Budget::create(['name' => 'RAPBS Uji', 'period_start' => today(), 'period_end' => today()->addYear(), 'status' => 'submitted', 'created_by' => $headmaster->id]);

        Livewire::actingAs($headmaster)->test(Budgets::class, ['budgetId' => $budget->id])
            ->call('decide', 'approved')
            ->assertForbidden();

        $this->assertSame('submitted', $budget->fresh()->status);
    }

    public function test_sync_command_adds_new_permissions_to_default_roles_without_touching_existing_ones(): void
    {
        $this->role('tu')->revokePermissionTo('ppdb.kelola');

        config(['hak_akses.modul.ekskul' => ['label' => 'Ekstrakurikuler', 'grup' => 'akademik', 'aksi' => ['lihat' => ['tu', 'guru'], 'kelola' => ['tu']]]]);
        Artisan::call('hak-akses:sinkron');

        $this->assertTrue($this->role('tu')->fresh()->hasPermissionTo('ekskul.kelola'));
        $this->assertTrue($this->role('guru')->fresh()->hasPermissionTo('ekskul.lihat'));
        $this->assertFalse($this->role('tu')->fresh()->hasPermissionTo('ppdb.kelola'), 'Izin yang sudah diatur admin tidak boleh dikembalikan.');
    }
}
