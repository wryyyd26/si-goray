<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\GateIdentityVerification;
use App\Models\AccessLog;
use App\Models\Identity;
use App\Models\PetugasGerbang;
use App\Models\QrTicket;
use App\Models\TariffReference;
use App\Models\User;
use App\Services\QrTicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

use RuntimeException;
use Tests\TestCase;

class GateAccessControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['identity.hash_key' => 'synthetic-gate-test-key']);

        // Pengamanan utama tetap melalui phpunit.xml / kredensial database khusus testing.
        if (DB::connection()->getDatabaseName() !== 'gor_reservation_testing') {
            throw new RuntimeException('Database testing tidak sesuai.');
        }
    }

    private function buatUser(): User
    {
        return User::create([
            'no_hp_email' => 'gate-api-' . Str::uuid() . '@example.com',
            'status_otp' => true,
        ]);
    }

    private function buatPetugas(User $user, bool $aktif = true): PetugasGerbang
    {
        $petugas = new PetugasGerbang();
        $petugas->user_id = $user->id;
        $petugas->nama = 'Petugas Pengujian';
        $petugas->username = 'gate_' . Str::lower(Str::random(12));
        $petugas->no_hp = '081234567890';
        $petugas->aktif = $aktif;
        $petugas->save();

        // Pastikan relasi benar-benar tersimpan, bukan hanya ada di array input.
        $this->assertDatabaseHas('petugas_gerbang', [
            'id' => $petugas->id,
            'user_id' => $user->id,
        ]);

        return $petugas;
    }

    private function buatQrValid(string $dob = '1990-01-01'): QrTicket
    {
        $user = $this->buatUser();
        $nik = '357601'.\Carbon\Carbon::parse($dob)->format('dmy').'0001';

        $identity = Identity::create([
            'user_id' => $user->id,
            'nik_enc' => $nik,
            'nik_hash' => hash_hmac('sha256', $nik, config('identity.hash_key')),
            'tanggal_lahir_enc' => $dob,
            'status_warga_kota' => false,
            'sumber_validasi' => 'local',
            'divalidasi_at' => now(),
        ]);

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
            'user_id' => $user->id,
            'identity_id' => $identity->id,
            'jenis_booking' => 'REGULER',
            'regular_slot_id' => $slotId,
            'event_schedule_id' => null,
            'tariff_id' => $tariff->id,
            'retribusi_diperlukan' => true,
            'status_booking' => 'CONFIRMED',
        ]);

        return app(QrTicketService::class)->generate($booking);
    }

    private function login(User $user, array $abilities = ['gate:scan']): string
    {
        $token = $user->createToken('gate-access', $abilities, now()->addHours(8))->plainTextToken;
        $this->activateToken($token);
        return $token;
    }

    private function activateToken(string $token): void
    {
        Auth::forgetGuards();
        $this->withToken($token);
    }

    private function requestGate(string $path, array $data)
    {
        // Real bearer token authentication on every request, no mocked token.
        Auth::forgetGuards();
        return $this->postJson('/api/gate/'.$path, $data);
    }

    private function open(QrTicket $qr): string
    {
        return $this->requestGate('scan', ['qr_payload' => $qr->payload_signed])
            ->assertStatus(202)->assertJsonPath('access_granted', false)
            ->assertJsonPath('status', 'PENDING')->json('verification_id');
    }

    private function confirm(string $id, array $data = [])
    {
        return $this->requestGate('verify-identity', $data + [
            'verification_id' => $id, 'document_type' => 'KTP_EL',
            'nik' => '3576010101900001', 'document_checked' => true, 'category_checked' => true,
        ]);
    }

    public function test_tanpa_login_ditolak(): void
    {
        $this->postJson('/api/gate/scan', ['qr_payload' => 'tidak-valid'])->assertUnauthorized();
        $this->postJson('/api/gate/verify-identity', [])->assertUnauthorized();
        $this->postJson('/api/gate/reject', [])->assertUnauthorized();
        $this->assertDatabaseCount('access_logs', 0);
    }

    public function test_user_biasa_ditolak(): void
    {
        $this->login($this->buatUser());
        $this->requestGate('scan', ['qr_payload' => 'tidak-valid'])->assertForbidden();
    }

    public function test_petugas_tidak_aktif_ditolak(): void
    {
        $user = $this->buatUser();
        $this->buatPetugas($user, false);
        $this->login($user);
        $this->requestGate('scan', ['qr_payload' => 'tidak-valid'])->assertForbidden();
    }

    public function test_token_tanpa_izin_scan_ditolak(): void
    {
        $user = $this->buatUser();
        $this->buatPetugas($user);
        $this->login($user, ['booking:read']);
        $this->requestGate('scan', ['qr_payload' => 'tidak-valid'])->assertForbidden();
    }

    public function test_petugas_aktif_dengan_izin_bisa_scan_dan_verifikasi(): void
    {
        $qr = $this->buatQrValid();
        $user = $this->buatUser();
        $petugas = $this->buatPetugas($user);
        $this->login($user);
        $id = $this->open($qr);
        $this->assertDatabaseHas('gate_identity_verifications', ['id' => $id, 'petugas_id' => $petugas->id, 'status' => 'PENDING']);
        $this->assertSame('AKTIF', $qr->fresh()->status_qr);
        $this->assertDatabaseCount('access_logs', 0);
        $this->confirm($id)->assertOk()->assertJsonPath('access_granted', true)
            ->assertJsonPath('hasil', 'BERHASIL')->assertJsonPath('reason', 'IDENTITY_MATCH');
        $this->assertSame('SUDAH_DIPAKAI', $qr->fresh()->status_qr);
        $this->assertDatabaseHas('gate_identity_verifications', ['id' => $id, 'status' => 'VERIFIED']);
        $this->assertDatabaseHas('access_logs', ['qr_ticket_id' => $qr->id, 'petugas_id' => $petugas->id, 'hasil_validasi' => 'BERHASIL']);
        $this->confirm($id)->assertConflict()->assertJsonPath('access_granted', false);
        $this->assertSame(1, AccessLog::where('hasil_validasi', 'BERHASIL')->count());
    }

    public function test_petugas_id_palsu_di_request_diabaikan(): void
    {
        $qr = $this->buatQrValid();
        $user = $this->buatUser();
        $petugasAsli = $this->buatPetugas($user);
        $petugasLain = $this->buatPetugas($this->buatUser());
        $this->login($user);
        $id = $this->requestGate('scan', [
            'qr_payload' => $qr->payload_signed, 'petugas_id' => $petugasLain->id,
        ])->assertStatus(202)->json('verification_id');
        $this->confirm($id, ['petugas_id' => $petugasLain->id])->assertOk();
        $this->assertDatabaseHas('access_logs', ['qr_ticket_id' => $qr->id, 'petugas_id' => $petugasAsli->id, 'hasil_validasi' => 'BERHASIL']);
        $this->assertDatabaseMissing('access_logs', ['qr_ticket_id' => $qr->id, 'petugas_id' => $petugasLain->id]);
    }

    public function test_payload_kosong_ditolak_validasi(): void
    {
        $user = $this->buatUser();
        $this->buatPetugas($user);
        $this->login($user);
        $this->requestGate('scan', [])->assertUnprocessable()->assertJsonValidationErrors('qr_payload');
    }

    public function test_salah_nik_meski_empat_digit_akhir_sama_dan_ulang_benar(): void
    {
        $qr = $this->buatQrValid();
        $user = $this->buatUser(); $this->buatPetugas($user); $this->login($user);
        $id = $this->open($qr);
        $r = $this->confirm($id, ['nik' => '3576020202900001'])->assertUnprocessable()
            ->assertJsonPath('reason', 'IDENTITY_MISMATCH')->assertJsonPath('attempts_remaining', 2)
            ->assertJsonPath('access_granted', false);
        $r->assertDontSee('3576020202900001');
        $this->assertSame('AKTIF', $qr->fresh()->status_qr);
        $this->assertSame(1, GateIdentityVerification::findOrFail($id)->attempt_count);
        $this->confirm($id)->assertOk()->assertJsonPath('access_granted', true);
    }

    public function test_rescan_tidak_mereset_sesi_dan_limit_tidak_reset_saat_regenerasi(): void
    {
        $qr = $this->buatQrValid();
        $user = $this->buatUser(); $this->buatPetugas($user); $this->login($user);
        $id = $this->open($qr);
        $expires = GateIdentityVerification::findOrFail($id)->expires_at;
        $this->confirm($id, ['nik' => '3576020202900001'])->assertUnprocessable();
        $this->assertSame($id, $this->open($qr));
        $this->assertTrue($expires->equalTo(GateIdentityVerification::findOrFail($id)->expires_at));
        $this->requestGate('reject', ['verification_id' => $id, 'reason' => 'DOKUMEN_KURANG'])
            ->assertOk()->assertJsonPath('status', 'DEFERRED')->assertJsonPath('access_granted', false);
        $qr = app(QrTicketService::class)->regenerate($qr->booking);
        $id2 = $this->open($qr);
        $this->confirm($id2, ['nik' => '3576020202900001'])->assertUnprocessable()->assertJsonPath('attempts_remaining', 1);
        $this->confirm($id2, ['nik' => '3576020202900001'])->assertStatus(429);
        $this->requestGate('scan', ['qr_payload' => $qr->payload_signed])->assertStatus(429);
        $this->assertSame('AKTIF', $qr->fresh()->status_qr);
        $this->assertSame(0, AccessLog::where('hasil_validasi', 'BERHASIL')->count());
    }

    public function test_petugas_lain_dan_token_baru_tidak_dapat_mengambil_sesi(): void
    {
        $qr = $this->buatQrValid();
        $user = $this->buatUser(); $this->buatPetugas($user); $old = $this->login($user);
        $id = $this->open($qr);
        $other = $this->buatUser(); $this->buatPetugas($other); $this->login($other);
        $this->requestGate('scan', ['qr_payload' => $qr->payload_signed])->assertConflict();
        $this->confirm($id)->assertNotFound();
        $this->requestGate('reject', ['verification_id' => $id, 'reason' => 'DOKUMEN_KURANG'])->assertNotFound();
        $this->login($user);
        $this->confirm($id)->assertNotFound();
        $this->activateToken($old);
        $this->confirm($id)->assertOk();
    }

    public function test_sesi_expired_tidak_dapat_dikonfirmasi(): void
    {
        $qr = $this->buatQrValid();
        $user = $this->buatUser(); $this->buatPetugas($user); $this->login($user);
        $id = $this->open($qr);
        $this->travel(6)->minutes();
        $this->confirm($id)->assertStatus(410);
        $this->assertSame('AKTIF', $qr->fresh()->status_qr);
        $this->assertDatabaseHas('gate_identity_verifications', ['id' => $id, 'status' => 'EXPIRED']);
        $this->assertNotSame($id, $this->open($qr));
    }

    public function test_status_petugas_dan_token_diperiksa_ulang(): void
    {
        $qr = $this->buatQrValid();
        $user = $this->buatUser(); $petugas = $this->buatPetugas($user); $this->login($user);
        $id = $this->open($qr);
        $petugas->update(['aktif' => false]);
        $this->confirm($id)->assertForbidden();
        $petugas->update(['aktif' => true]);
        $user->tokens()->delete();
        $this->confirm($id)->assertUnauthorized();
        $this->assertSame('AKTIF', $qr->fresh()->status_qr);
    }

    public function test_booking_batal_atau_regenerasi_sesudah_scan_ditolak(): void
    {
        $qr = $this->buatQrValid();
        $user = $this->buatUser(); $this->buatPetugas($user); $this->login($user);
        $id = $this->open($qr);
        $newQr = app(QrTicketService::class)->regenerate($qr->booking);
        $this->confirm($id)->assertConflict();
        $newId = $this->open($newQr);
        $newQr->booking->update(['status_booking' => 'CANCELLED']);
        $this->confirm($newId)->assertConflict();
        $this->assertSame(0, AccessLog::where('hasil_validasi', 'BERHASIL')->count());
    }

    public function test_dokumen_dan_nik_harus_sesuai_format(): void
    {
        $qr = $this->buatQrValid();
        $user = $this->buatUser(); $this->buatPetugas($user); $this->login($user);
        $id = $this->open($qr);
        foreach ([['nik' => 3576010101900001], ['nik' => '0001']] as $bad) {
            $this->confirm($id, $bad)->assertUnprocessable()->assertJsonValidationErrors('nik');
        }
        $this->confirm($id, ['document_checked' => false])->assertUnprocessable();
        $this->confirm($id, ['category_checked' => false])->assertUnprocessable();
        $this->confirm($id, ['document_type' => 'KIA'])->assertUnprocessable();
        $this->assertSame(0, GateIdentityVerification::findOrFail($id)->attempt_count);
        $this->assertSame('AKTIF', $qr->fresh()->status_qr);
    }

    public function test_pelajar_kia_dan_nik_anak_dapat_diverifikasi(): void
    {
        $qr = $this->buatQrValid(now()->subYears(14)->toDateString());
        $user = $this->buatUser(); $this->buatPetugas($user); $this->login($user);
        $response = $this->requestGate('scan', ['qr_payload' => $qr->payload_signed])
            ->assertStatus(202)->assertJsonPath('visitor_category', 'AGE_5_TO_16');
        $this->assertContains('KIA', $response->json('allowed_documents'));
        $this->confirm($response->json('verification_id'), ['document_type' => 'KIA', 'nik' => $qr->booking->identity->nik_enc])->assertOk();
    }

    public function test_anak_kecil_memerlukan_dokumen_wali_dan_dokumen_anak(): void
    {
        $qr = $this->buatQrValid(now()->subYears(3)->toDateString());
        $user = $this->buatUser(); $this->buatPetugas($user); $this->login($user);
        $response = $this->requestGate('scan', ['qr_payload' => $qr->payload_signed])
            ->assertStatus(202)->assertJsonPath('visitor_category', 'UNDER_5');
        $this->assertSame(['WALI_DAN_DOKUMEN_ANAK'], $response->json('allowed_documents'));
        $id = $response->json('verification_id');
        $this->confirm($id, ['document_type' => 'KIA'])->assertUnprocessable();
        $this->confirm($id, ['document_type' => 'WALI_DAN_DOKUMEN_ANAK', 'nik' => $qr->booking->identity->nik_enc])->assertOk();
    }

    public function test_kegagalan_menyimpan_log_rollback_status_tiket(): void
    {
        $qr = $this->buatQrValid();
        $user = $this->buatUser(); $this->buatPetugas($user); $this->login($user);
        $id = $this->open($qr);
        AccessLog::creating(function () { throw new RuntimeException('Synthetic log failure.'); });
        try {
            $this->confirm($id)->assertServerError();
        } finally {
            AccessLog::flushEventListeners();
        }
        $this->assertSame('AKTIF', $qr->fresh()->status_qr);
        $this->assertSame('PENDING', GateIdentityVerification::findOrFail($id)->status);
        $this->assertDatabaseCount('access_logs', 0);
    }
    public function test_missing_hash_key_returns_503_without_consuming_qr(): void
    {
        $qr = $this->buatQrValid();
        $user = $this->buatUser(); $this->buatPetugas($user); $this->login($user);
        $id = $this->open($qr);
        config(['identity.hash_key' => null]);
        $this->confirm($id)->assertStatus(503)->assertJsonPath('access_granted', false);
        $this->assertSame(0, GateIdentityVerification::findOrFail($id)->attempt_count);
        $this->assertSame('AKTIF', $qr->fresh()->status_qr);
        $this->assertDatabaseCount('access_logs', 0);
    }

    public function test_non_gate_token_even_with_ability_is_rejected(): void
    {
        $user = $this->buatUser(); $this->buatPetugas($user);
        $this->activateToken($user->createToken('pengunjung-access', ['gate:scan'], now()->addHours(8))->plainTextToken);
        $this->requestGate('scan', ['qr_payload' => 'invalid'])->assertForbidden();
    }

    public function test_session_write_failure_rolls_back_qr_and_success_log(): void
    {
        $qr = $this->buatQrValid();
        $user = $this->buatUser(); $this->buatPetugas($user); $this->login($user);
        $id = $this->open($qr);
        GateIdentityVerification::updating(function (GateIdentityVerification $session) {
            if ($session->status === GateIdentityVerification::VERIFIED) {
                throw new RuntimeException('Synthetic session write failure.');
            }
        });
        try {
            $this->confirm($id)->assertServerError();
        } finally {
            GateIdentityVerification::flushEventListeners();
        }
        $this->assertSame('AKTIF', $qr->fresh()->status_qr);
        $this->assertSame('PENDING', GateIdentityVerification::findOrFail($id)->status);
        $this->assertDatabaseCount('access_logs', 0);
    }
    public function test_sesi_masih_valid_setelah_empat_menit(): void
{
    $qr = $this->buatQrValid();
    $user = $this->buatUser();

    $this->buatPetugas($user);
    $this->login($user);

    $id = $this->open($qr);

    $this->travel(4)->minutes();

    $this->confirm($id)
        ->assertOk()
        ->assertJsonPath('access_granted', true);
}
}
