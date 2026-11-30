<?php

namespace Tests\Feature;

use App\Models\AttendanceKiosk;
use App\Models\Setting;
use App\Models\StaffQrCard;
use App\Models\User;
use App\Support\KioskToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KioskTokenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-07 07:00:05'));
    }

    public function test_current_token_is_valid(): void
    {
        $kiosk = AttendanceKiosk::factory()->create();

        $this->assertTrue(KioskToken::verify($kiosk, KioskToken::current($kiosk)['token']));
    }

    public function test_token_from_previous_window_is_accepted_but_older_is_rejected(): void
    {
        $kiosk = AttendanceKiosk::factory()->create();
        $token = KioskToken::current($kiosk)['token'];

        Carbon::setTestNow(now()->addSeconds(30));
        $this->assertTrue(KioskToken::verify($kiosk, $token), 'Jendela sebelumnya masih diterima');

        Carbon::setTestNow(now()->addSeconds(30));
        $this->assertFalse(KioskToken::verify($kiosk, $token), 'Token lebih dari satu jendela ditolak');
    }

    public function test_token_of_another_kiosk_is_rejected(): void
    {
        $kiosk = AttendanceKiosk::factory()->create();
        $other = AttendanceKiosk::factory()->create();

        $this->assertFalse(KioskToken::verify($other, KioskToken::current($kiosk)['token']));
        $this->assertFalse(KioskToken::verify($kiosk, null));
        $this->assertFalse(KioskToken::verify($kiosk, 'bukan-token'));
    }

    public function test_ttl_follows_settings_and_is_clamped(): void
    {
        Setting::put(['staff_qr_ttl' => '60']);
        $this->assertSame(60, KioskToken::ttl());

        Setting::put(['staff_qr_ttl' => '5']);
        $this->assertSame(KioskToken::MIN_TTL, KioskToken::ttl());

        Setting::put(['staff_qr_ttl' => '999']);
        $this->assertSame(KioskToken::MAX_TTL, KioskToken::ttl());
    }

    public function test_expires_in_counts_down_to_next_window(): void
    {
        $kiosk = AttendanceKiosk::factory()->create();

        $current = KioskToken::current($kiosk);

        $this->assertSame(30, $current['ttl']);
        $this->assertGreaterThan(0, $current['expires_in']);
        $this->assertLessThanOrEqual(30, $current['expires_in']);
    }

    public function test_kiosk_secret_is_encrypted_at_rest(): void
    {
        $kiosk = AttendanceKiosk::factory()->create();

        $raw = DB::table('attendance_kiosks')->where('id', $kiosk->id)->value('secret');

        $this->assertNotSame($kiosk->secret, $raw);
        $this->assertSame(64, strlen($kiosk->secret));
    }

    public function test_activation_token_is_single_use_and_binds_device(): void
    {
        $kiosk = AttendanceKiosk::factory()->create();
        $token = $kiosk->createActivationToken();

        $found = AttendanceKiosk::findByActivationToken($token);
        $this->assertTrue($found->is($kiosk));

        $device = $found->bindDevice();
        $this->assertTrue($kiosk->fresh()->deviceMatches($device));
        $this->assertNull(AttendanceKiosk::findByActivationToken($token), 'Link aktivasi hanya sekali pakai');

        $kiosk->fresh()->revokeDevice();
        $this->assertFalse($kiosk->fresh()->deviceMatches($device));
    }

    public function test_activation_token_expires_after_one_day(): void
    {
        $kiosk = AttendanceKiosk::factory()->create();
        $token = $kiosk->createActivationToken();

        Carbon::setTestNow(now()->addDay()->addMinute());

        $this->assertNull(AttendanceKiosk::findByActivationToken($token));
    }

    public function test_qr_card_payload_resolves_and_reissue_invalidates_old_card(): void
    {
        $user = User::factory()->role('guru')->create();
        $card = StaffQrCard::issueFor($user);
        $payload = $card->payload();

        $this->assertTrue(StaffQrCard::findByPayload($payload)->is($card));
        $this->assertNotSame($card->token(), $card->token_hash, 'Token mentah tidak disimpan');

        $newCard = StaffQrCard::issueFor($user);

        $this->assertFalse(StaffQrCard::findByPayload($payload)->isActive(), 'Kartu lama dicabut otomatis');
        $this->assertTrue(StaffQrCard::findByPayload($newCard->payload())->isActive());
        $this->assertNull(StaffQrCard::findByPayload('SPSKARTU:'.$newCard->id.':palsu'));
        $this->assertNull(StaffQrCard::findByPayload('https://contoh.test'));
    }
}
