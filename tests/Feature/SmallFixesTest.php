<?php

namespace Tests\Feature;

use App\Livewire\Communication\Announcements;
use App\Livewire\Learning\DailyNotes;
use App\Models\User;
use Database\Seeders\CoreSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

/** Perbaikan kecil: notifikasi tanpa emoji, validasi tanggal buku penghubung, nama method Livewire yang aman. */
class SmallFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CoreSeeder::class, DemoSeeder::class]);
    }

    public function test_urgent_announcement_notification_uses_text_and_icon_instead_of_emoji(): void
    {
        $headmaster = User::where('email', 'kepsek@sps.test')->sole();
        $teacher = User::where('email', 'guru@sps.test')->sole();

        Livewire::actingAs($headmaster)->test(Announcements::class)
            ->call('create')
            ->set('form.title', 'Sekolah libur karena banjir')
            ->set('form.body', 'Kegiatan belajar diliburkan besok.')
            ->set('form.audience', 'pegawai')
            ->set('form.is_urgent', true)
            ->call('save')
            ->assertHasNoErrors();

        $notification = $teacher->notifications()->latest()->firstOrFail();
        $this->assertSame('Penting: Sekolah libur karena banjir', $notification->data['title']);
        $this->assertSame('siren', $notification->data['icon']);
        $this->assertDoesNotMatchRegularExpression('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}]/u', $notification->data['title']);
    }

    /**
     * Di browser, $wire.upload / $wire.set / … adalah fungsi bawaan Livewire. Method komponen dengan nama itu
     * tidak pernah terpanggil dari wire:click/wire:submit (dulu tombol "Unggah" galeri error karena ini).
     */
    public function test_no_livewire_component_method_collides_with_reserved_wire_names(): void
    {
        $reserved = ['on', 'el', 'id', 'js', 'get', 'set', 'refs', 'call', 'hook', 'watch', 'dirty', 'effect', 'commit', 'errors', 'island',
            'upload', 'entangle', 'dispatch', 'intercept', 'dispatchTo', 'dispatchSelf', 'dispatchEl', 'dispatchRef', 'removeUpload', 'cancelUpload', 'uploadMultiple'];

        $collisions = [];
        foreach (File::allFiles(app_path('Livewire')) as $file) {
            $class = 'App\\Livewire\\'.str_replace(['/', '.php'], ['\\', ''], str_replace('\\', '/', $file->getRelativePathname()));
            if (! class_exists($class) || ! is_subclass_of($class, Component::class)) {
                continue;
            }
            foreach ((new \ReflectionClass($class))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() === $class && in_array($method->getName(), $reserved, true)) {
                    $collisions[] = $class.'::'.$method->getName();
                }
            }
        }

        $this->assertSame([], $collisions);
    }

    public function test_daily_notes_ignore_invalid_or_future_dates_from_the_url(): void
    {
        $teacher = User::where('email', 'guru@sps.test')->sole();
        $today = today()->toDateString();

        foreach (['kemarin', '2026-02-30', today()->addDay()->toDateString(), "2026-01-01' or 1=1"] as $date) {
            Livewire::withQueryParams(['tanggal' => $date])->actingAs($teacher)->test(DailyNotes::class)
                ->assertOk()
                ->assertSet('date', $today);
        }

        $yesterday = today()->subDay()->toDateString();
        Livewire::withQueryParams(['tanggal' => $yesterday])->actingAs($teacher)->test(DailyNotes::class)
            ->assertSet('date', $yesterday)
            ->set('date', 'bukan-tanggal')
            ->assertSet('date', $today);
    }
}
