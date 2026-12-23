<?php

namespace Tests\Feature;

use App\Models\AccessLog;
use App\Models\Booking;
use App\Models\GateIdentityVerification;
use App\Models\Identity;
use App\Models\PetugasGerbang;
use App\Models\TariffReference;
use App\Models\User;
use App\Services\GateIdentityMatcher;
use App\Services\IdentityService;
use App\Services\QrTicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class GateIdentityFoundationTest extends TestCase
{
    use RefreshDatabase;

    private const NIK = '3576010101900001';
    private const OTHER_NIK = '3576020202900001';

    protected function setUp(): void
    {
        parent::setUp();
        config(['identity.hash_key' => 'synthetic-test-key-only']);
    }

    private function user(): User
    {
        return User::factory()->create();
    }

    private function identity(): Identity
    {
        return app(IdentityService::class)->createIdentity(
            $this->user()->id,
            self::NIK,
            '1990-01-01'
        );
    }

    public function test_matches_nik_created_by_existing_identity_service(): void
    {
        $identity = $this->identity();

        $this->assertTrue(app(GateIdentityMatcher::class)->matches($identity->fresh(), self::NIK));
        $this->assertNotSame(self::NIK, DB::table('identities')->where('id', $identity->id)->value('nik_enc'));
        $this->assertArrayNotHasKey('nik_hash', $identity->toArray());
        $this->assertArrayNotHasKey('nik_enc', $identity->toArray());
    }

    public function test_other_nik_with_same_last_four_digits_is_rejected(): void
    {
        $identity = $this->identity();

        $this->assertSame(substr(self::NIK, -4), substr(self::OTHER_NIK, -4));
        $this->assertFalse(app(GateIdentityMatcher::class)->matches($identity, self::OTHER_NIK));
    }

    public function test_nik_must_match_exactly_sixteen_ascii_digits(): void
    {
        $identity = $this->identity();
        $matcher = app(GateIdentityMatcher::class);

        foreach (['0001', '', self::NIK.' ', self::NIK."\n", 'a'.substr(self::NIK, 1), str_repeat('１', 16)] as $invalid) {
            $this->assertFalse($matcher->matches($identity, $invalid));
        }
    }

    public function test_missing_hash_key_fails_closed(): void
    {
        $identity = $this->identity();
        config(['identity.hash_key' => null]);

        $this->expectException(RuntimeException::class);
        app(GateIdentityMatcher::class)->matches($identity, self::NIK);
    }

    public function test_wrong_hash_key_and_corrupted_hash_do_not_match(): void
    {
        $identity = $this->identity();
        $matcher = app(GateIdentityMatcher::class);

        config(['identity.hash_key' => 'different-test-key']);
        $this->assertFalse($matcher->matches($identity, self::NIK));

        $identity->nik_hash = 'broken';
        $this->assertFalse($matcher->matches($identity, self::NIK));
    }

    public function test_verification_relations_and_sensitive_token_id(): void
    {
        $identity = $this->identity();
        $slotId = (string) Str::uuid();
        DB::table('regular_slots')->insert([
            'id' => $slotId,
            'tanggal' => now()->addDays(7)->toDateString(),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'kapasitas' => 100,
            'kuota_terpakai' => 0,
        ]);
        $tariff = TariffReference::create([
            'jenis_pengunjung' => 'LUAR_KOTA',
            'nominal' => 50000,
            'berlaku_mulai' => now()->subDay()->toDateString(),
            'aktif' => true,
        ]);
        $booking = Booking::create([
            'user_id' => $identity->user_id,
            'identity_id' => $identity->id,
            'jenis_booking' => 'REGULER',
            'regular_slot_id' => $slotId,
            'event_schedule_id' => null,
            'tariff_id' => $tariff->id,
            'retribusi_diperlukan' => true,
            'status_booking' => 'CONFIRMED',
        ]);
        $qr = app(QrTicketService::class)->generate($booking);
        $officer = $this->user();
        $petugas = PetugasGerbang::create([
            'user_id' => $officer->id,
            'nama' => 'Petugas Uji',
            'username' => 'gate_'.Str::random(12),
            'aktif' => true,
        ]);
        $token = $officer->createToken('gate-access', ['gate:scan'], now()->addHours(8))->accessToken;
        $verification = new GateIdentityVerification();
        $verification->qr_ticket_id = $qr->id;
        $verification->identity_id = $identity->id;
        $verification->petugas_id = $petugas->id;
        $verification->auth_token_id = $token->id;
        $verification->status = GateIdentityVerification::PENDING;
        $verification->expires_at = now()->addMinutes(2);
        $verification->save();

        $verification->refresh();
        $this->assertSame($qr->id, $verification->qrTicket->id);
        $this->assertSame($identity->id, $verification->identity->id);
        $this->assertSame($petugas->id, $verification->petugas->id);
        $this->assertNull($verification->accessLog);
        $this->assertSame(0, $verification->attempt_count);
        $this->assertNotNull($verification->expires_at);
        $this->assertSame(GateIdentityVerification::PENDING, $verification->status);
        $this->assertArrayNotHasKey('auth_token_id', $verification->toArray());
        $this->assertSame('AKTIF', $qr->fresh()->status_qr);
        $this->assertDatabaseCount('access_logs', 0);

        // Pencabutan token tidak boleh memerlukan penghapusan histori sesi.
        $token->delete();
        $this->assertModelExists($verification);
    }
}
