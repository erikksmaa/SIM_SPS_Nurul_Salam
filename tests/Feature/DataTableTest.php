<?php

namespace Tests\Feature;

use App\Livewire\Students\Index as StudentsIndex;
use App\Models\ClassGroup;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Support\Table\Filter;
use Database\Seeders\CoreSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Fondasi tabel data (WithDataTable + Filter) diuji lewat halaman Peserta didik. */
class DataTableTest extends TestCase
{
    use RefreshDatabase;

    private User $tu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CoreSeeder::class, DemoSeeder::class]);
        $this->tu = User::where('email', 'tu@sps.test')->sole();
    }

    /**
     * Isi CSV dari efek unduhan Livewire.
     *
     * @return list<list<string>>
     */
    public static function csvRows(Testable $component): array
    {
        $content = base64_decode($component->effects['download']['content']);
        $lines = preg_split('/\r?\n/', trim(substr($content, 3)));

        return array_map(fn ($line) => str_getcsv($line, ';'), $lines);
    }

    public function test_filter_values_from_the_url_are_normalized(): void
    {
        $select = Filter::select('status', 'Status', ['aktif' => 'Aktif']);
        $this->assertSame(['status' => ''], $select->normalize(['status' => 'hacked']));
        $this->assertSame(['status' => ''], $select->normalize(['status' => ['aktif']]));
        $this->assertSame(['status' => 'aktif'], $select->normalize(['status' => 'aktif']));

        $dates = Filter::dateRange('masuk', 'Masuk', 'enrolled_at');
        $this->assertSame(['masuk_dari' => '', 'masuk_sampai' => '2026-02-28'], $dates->normalize(['masuk_dari' => '2026-02-30', 'masuk_sampai' => '2026-02-28']));
        $this->assertSame(['masuk_dari' => '', 'masuk_sampai' => ''], $dates->normalize(['masuk_dari' => "2026-01-01' or 1=1"]));

        $numbers = Filter::numberRange('nominal', 'Nominal', 'amount');
        $this->assertSame(['nominal_min' => '1000', 'nominal_maks' => ''], $numbers->normalize(['nominal_min' => '1000', 'nominal_maks' => '-5']));

        $boolean = Filter::boolean('alergi', 'Alergi', fn ($q) => $q);
        $this->assertSame(['alergi' => '1'], $boolean->normalize(['alergi' => 'true']));
        $this->assertSame(['alergi' => ''], $boolean->normalize(['alergi' => 'ya']));
    }

    public function test_default_sort_and_status_filter_apply(): void
    {
        $component = Livewire::actingAs($this->tu)->test(StudentsIndex::class);

        $names = $component->viewData('students')->pluck('name')->all();
        $sorted = $names;
        sort($sorted, SORT_STRING | SORT_FLAG_CASE);
        $this->assertSame($sorted, $names);
        $this->assertTrue($component->viewData('students')->every(fn ($s) => $s->status === 'aktif'));
        $component->assertSee('Status: Aktif');
    }

    public function test_unknown_sort_columns_and_page_sizes_fall_back_to_defaults(): void
    {
        $component = Livewire::withQueryParams(['urut' => 'password', 'arah' => 'sideways', 'baris' => 7])
            ->actingAs($this->tu)->test(StudentsIndex::class);

        $this->assertSame('name', $component->viewData('table')->sort);
        $this->assertSame('asc', $component->viewData('table')->direction);
        $this->assertSame(25, $component->viewData('students')->perPage());

        $component->call('sortBy', 'name; drop table students')->call('sortUsing', 'password:asc');
        $this->assertSame('name', $component->viewData('table')->sort);
    }

    public function test_query_string_keys_set_filters_sort_and_page_size(): void
    {
        $group = ClassGroup::whereHas('students')->firstOrFail();

        $component = Livewire::withQueryParams(['kelompok' => $group->id, 'status' => '', 'urut' => 'nis', 'arah' => 'desc', 'baris' => 10])
            ->actingAs($this->tu)->test(StudentsIndex::class);

        $students = $component->viewData('students');
        $this->assertSame(10, $students->perPage());
        $this->assertTrue($students->every(fn ($s) => $s->class_group_id === $group->id));
        $this->assertSame($group->students()->count(), $students->total());
        $component->assertSee('Kelompok: '.$group->name)->assertDontSee('Status: Aktif');
    }

    public function test_clicking_a_column_toggles_direction_and_chips_can_be_removed(): void
    {
        $component = Livewire::actingAs($this->tu)->test(StudentsIndex::class)
            ->call('sortBy', 'name');
        $this->assertSame(['name', 'desc'], [$component->get('sort'), $component->get('direction')]);

        $component->call('sortBy', 'name');
        $this->assertSame(['', ''], [$component->get('sort'), $component->get('direction')], 'Kembali ke urutan bawaan membersihkan URL.');

        $component->set('filter.jk', 'P')->call('removeFilter', 'status');
        $students = $component->viewData('students');
        $this->assertSame(Student::where('gender', 'P')->count(), $students->total());

        $component->call('resetFilters');
        $this->assertSame(Student::active()->count(), $component->viewData('students')->total());
    }

    public function test_search_does_not_escape_the_teacher_group_scope(): void
    {
        $teacher = User::where('email', 'guru@sps.test')->sole();
        $taught = $teacher->teachingGroups()->pluck('id');
        $outsider = Student::whereNotIn('class_group_id', $taught)->where('status', 'aktif')->firstOrFail();

        $component = Livewire::actingAs($teacher)->test(StudentsIndex::class)->set('filter.cari', $outsider->name);
        $this->assertSame(0, $component->viewData('students')->total());

        $component->set('filter.cari', '')->set('filter.kelompok', (string) $outsider->class_group_id);
        $this->assertTrue($component->viewData('students')->every(fn ($s) => $taught->contains($s->class_group_id)));
    }

    public function test_csv_export_follows_active_filters_and_sort(): void
    {
        $component = Livewire::actingAs($this->tu)->test(StudentsIndex::class)
            ->set('filter.jk', 'L')
            ->call('sortBy', 'name')
            ->call('export');

        $rows = self::csvRows($component);
        $this->assertSame('NIS', $rows[0][0]);
        $expected = Student::active()->where('gender', 'L')->orderByDesc('name')->orderByDesc('id')->pluck('name')->all();
        $this->assertSame($expected, array_column(array_slice($rows, 1), 3));
    }

    /** Bawaan guru tidak punya izin ekspor; bila admin memberikannya lewat matriks, batas kelompok tetap berlaku. */
    public function test_teacher_csv_exports_only_taught_groups_from_list_and_report_page(): void
    {
        Role::where('name', 'guru')->sole()->givePermissionTo('peserta_didik.ekspor');
        $teacher = User::where('email', 'guru@sps.test')->sole();
        $taughtNames = Student::whereIn('class_group_id', $teacher->teachingGroups()->pluck('id'))->pluck('name');

        $rows = self::csvRows(Livewire::actingAs($teacher)->test(StudentsIndex::class)->set('filter.status', '')->call('export'));
        $this->assertEqualsCanonicalizing($taughtNames->all(), array_column(array_slice($rows, 1), 3));

        $response = $this->actingAs($teacher)->get(route('exports.download', 'students'))->assertOk();
        $reportRows = array_map(fn ($line) => str_getcsv($line, ';'), preg_split('/\r?\n/', trim(substr($response->streamedContent(), 3))));
        $this->assertEqualsCanonicalizing($taughtNames->all(), array_column(array_slice($reportRows, 1), 3));
    }

    public function test_export_requires_export_permission(): void
    {
        $this->tu->roles->first()->revokePermissionTo('peserta_didik.ekspor');

        Livewire::actingAs($this->tu->fresh())->test(StudentsIndex::class)->call('export')->assertForbidden();
    }

    public function test_page_renders_with_every_filter_filled(): void
    {
        $this->actingAs($this->tu)
            ->get(route('students.index', ['cari' => 'a', 'status' => 'aktif', 'jk' => 'L', 'masuk_dari' => '2020-01-01', 'masuk_sampai' => '2030-01-01', 'alergi' => '1', 'urut' => 'usia', 'arah' => 'desc', 'baris' => 50]))
            ->assertOk()
            ->assertSee('Tanggal masuk: 1 Jan 2020 – 1 Jan 2030')
            ->assertSee('Punya alergi');
    }
}
