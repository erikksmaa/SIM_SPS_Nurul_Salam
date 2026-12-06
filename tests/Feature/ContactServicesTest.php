<?php

namespace Tests\Feature;

use App\Livewire\Cms\FeedbackTickets;
use App\Livewire\Site\FeedbackCheck;
use App\Livewire\Site\FeedbackForm;
use App\Models\Faq;
use App\Models\FeedbackTicket;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\CoreSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Tahap 7 website publik: kontak, lokasi, saran & pengaduan (tiket), FAQ per topik, pencarian, halaman error. */
class ContactServicesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CoreSeeder::class, DemoSeeder::class]);
    }

    private function user(string $role): User
    {
        return User::where('email', "{$role}@sps.test")->sole();
    }

    public function test_contact_and_location_pages_show_school_contacts(): void
    {
        $this->get(route('contact'))->assertOk()
            ->assertSee(setting('address'))->assertSee(setting('phone'))->assertSee('wa.me/'.setting('whatsapp'), false)
            ->assertSee('Kirim pertanyaan')->assertSee(route('site.location'), false);

        $this->get(route('site.location'))->assertOk()
            ->assertSee('Buka di Google Maps')
            ->assertSee('google.com/maps/dir/?api=1&amp;destination=', false)
            ->assertSee('Dari Alun-alun Kedungwuni');
    }

    public function test_faq_page_groups_questions_by_topic(): void
    {
        Faq::create(['topic' => 'Seragam', 'question' => 'Kapan seragam dibagikan?', 'answer' => 'Saat daftar ulang.', 'sort' => 99]);

        $this->get(route('faq'))->assertOk()
            ->assertSeeInOrder(['Pendaftaran', 'Berapa usia minimal', 'Kegiatan belajar', 'Seragam', 'Kapan seragam dibagikan?'])
            ->assertSee('id="topik-seragam"', false);
    }

    public function test_feedback_ticket_can_be_sent_and_checked_with_phone_digits(): void
    {
        Storage::fake('local');

        $code = Livewire::test(FeedbackForm::class)
            ->set('category', 'pengaduan')
            ->set('name', 'Ayah Rafa')
            ->set('phone', '0812-3456-7788')
            ->set('message', 'Gerbang belakang sering terbuka saat jam pulang.')
            ->set('photo', UploadedFile::fake()->image('gerbang.jpg', 800, 600))
            ->call('send')
            ->assertHasNoErrors()
            ->get('ticketCode');

        $ticket = FeedbackTicket::where('code', $code)->sole();
        $this->assertSame('7788', $ticket->phone_last4);
        $this->assertStringStartsWith('SP-', $ticket->code);
        Storage::disk('local')->assertExists($ticket->attachment);
        $this->assertTrue($this->user('kepsek')->notifications()->where('data', 'like', '%'.$code.'%')->exists());
        $this->assertFalse($this->user('tu')->notifications()->where('data', 'like', '%'.$code.'%')->exists());

        Livewire::test(FeedbackCheck::class)->set('code', $code)->set('last4', '0000')->call('check')->assertHasErrors('last4');
        Livewire::test(FeedbackCheck::class)->set('code', strtolower($code))->set('last4', '7788')->call('check')
            ->assertHasNoErrors()->assertSee('Gerbang belakang')->assertSee('Belum ada tanggapan');
    }

    public function test_anonymous_feedback_keeps_only_the_last_phone_digits(): void
    {
        Livewire::test(FeedbackForm::class)
            ->set('anonymous', true)
            ->set('phone', '081299991234')
            ->set('message', 'Mohon ada tempat duduk untuk orang tua yang menunggu.')
            ->call('send')
            ->assertHasNoErrors();

        $ticket = FeedbackTicket::latest('id')->first();
        $this->assertTrue($ticket->is_anonymous);
        $this->assertNull($ticket->name);
        $this->assertNull($ticket->phone);
        $this->assertSame('1234', $ticket->phone_last4);
    }

    public function test_only_headmaster_and_admin_read_and_answer_tickets(): void
    {
        $ticket = FeedbackTicket::where('code', 'SP-CONTOH2')->sole();

        foreach (['admin', 'kepsek'] as $role) {
            $this->actingAs($this->user($role))->get(route('cms.feedback'))->assertOk()->assertSee('SP-CONTOH2');
        }
        foreach (['tu', 'guru', 'bendahara', 'wali'] as $role) {
            $this->actingAs($this->user($role))->get(route('cms.feedback'))->assertForbidden();
        }

        Livewire::actingAs($this->user('kepsek'))->test(FeedbackTickets::class)
            ->set("drafts.{$ticket->id}.status", 'selesai')
            ->set("drafts.{$ticket->id}.response", 'Terima kasih, Ayah/Bunda.')
            ->call('respond', $ticket->id)
            ->assertHasNoErrors();

        $ticket->refresh();
        $this->assertSame('selesai', $ticket->status);
        $this->assertNotNull($ticket->responded_at);

        Livewire::test(FeedbackCheck::class)->set('code', 'SP-CONTOH2')->set('last4', '4321')->call('check')
            ->assertSee('Terima kasih, Ayah/Bunda.')->assertSee('Selesai');
    }

    public function test_search_finds_public_content_only(): void
    {
        Post::where('is_published', true)->first()->update(['title' => 'Kunjungan kebun stroberi']);
        Post::create(['title' => 'Draf stroberi rahasia', 'slug' => 'draf-stroberi', 'body' => 'x', 'is_published' => false]);

        $this->get(route('site.search', ['q' => 'stroberi']))->assertOk()
            ->assertSee('Kunjungan kebun stroberi')->assertDontSee('Draf stroberi rahasia')
            ->assertSee('noindex', false);

        $this->get(route('site.search', ['q' => 'RPPH minggu']))->assertOk()->assertSee('Tidak ditemukan');
        $this->get(route('site.search', ['q' => 'lokasi']))->assertOk()->assertSee(route('site.location'), false);
        $this->get(route('site.search', ['q' => 'a']))->assertOk()->assertSee('Mau cari apa?');
        $this->get(route('home'))->assertSee('id="site-search-input"', false);
    }

    public function test_error_pages_use_the_public_style(): void
    {
        $this->get('/halaman-yang-tidak-ada')->assertNotFound()
            ->assertSee('Ups, halamannya tidak ada')->assertSee('bg-buku-tulis', false)->assertSee('Cari di website');

        foreach ([419 => 'Sesi Anda sudah berakhir', 429 => 'Pelan-pelan dulu', 500 => 'Maaf, ada yang tidak beres', 503 => 'Website sedang dirapikan'] as $code => $text) {
            $this->assertStringContainsString($text, view("errors.{$code}")->render());
        }
    }
}
