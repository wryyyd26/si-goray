<?php

namespace Tests\Feature;

use App\Models\AccessLog;
use App\Models\Booking;
use App\Models\Identity;
use App\Models\PetugasGerbang;
use App\Models\TariffReference;
use App\Models\User;
use App\Services\GateAccessService;
use App\Services\GateIdentityVerificationService;
use App\Services\QrTicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class GateAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        // PASTIKAN phpunit.xml sudah mengarahkan database ke gor_reservation_testing.
        // Pemeriksaan ini dilakukan setelah parent::setUp(), jadi bukan pengganti
        // isolasi database melalui konfigurasi/izin pengguna MySQL.
        parent::setUp();
        config(['identity.hash_key' => 'synthetic-gate-test-key']);

        if (DB::connection()->getDatabaseName() !== 'gor_reservation_testing') {
            throw new RuntimeException('Database testing tidak sesuai.');
        }
    }

    private function buatBooking(string $status = 'CONFIRMED'): Booking
    {
        $user = User::create([
            'no_hp_email' => 'gate-' . Str::uuid() . '@example.com',
            'status_otp' => true,
        ]);

        $nik = '3576010101900001';
        $identity = Identity::create([
            'user_id' => $user->id,
            'nik_enc' => $nik,
            'nik_hash' => hash_hmac('sha256', $nik, config('identity.hash_key')),
            'tanggal_lahir_enc' => '1990-01-01',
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

        return Booking::create([
            'user_id' => $user->id,
            'identity_id' => $identity->id,
            'jenis_booking' => 'REGULER',
            'regular_slot_id' => $slotId,
            'event_schedule_id' => null,
            'tariff_id' => $tariff->id,
            'retribusi_diperlukan' => true,
            'status_booking' => $status,
        ]);
    }

    private function buatPetugas(bool $aktif = true): PetugasGerbang
    {
        return PetugasGerbang::create([
            'user_id' => User::factory()->create()->id,
            'nama' => 'Petugas Pengujian',
            'username' => 'gate_' . Str::lower(Str::random(12)),
            'no_hp' => '081234567890',
            'aktif' => $aktif,
        ]);
    }

    private function buatQrValid(): \App\Models\QrTicket
    {
        return app(QrTicketService::class)->generate($this->buatBooking());
    }

    private function scan(string $payload, PetugasGerbang $petugas): array
    {
        $token = $petugas->user->tokens()->where('name', 'gate-access')->first()
            ?? $petugas->user->createToken('gate-access', ['gate:scan'], now()->addHours(8))->accessToken;

        return app(GateAccessService::class)->scan($payload, $petugas->user, $token->id);
    }

    private function confirm(array $scan, PetugasGerbang $petugas, string $nik = '3576010101900001'): array
    {
        $token = $petugas->user->tokens()->where('name', 'gate-access')->firstOrFail();

        return app(GateIdentityVerificationService::class)->verify(
            $scan['verification_id'], $petugas->user, $token->id, 'KTP_EL', $nik, true, true
        );
    }

    public function test_scan_valid_membuat_sesi_dan_verifikasi_menghabiskan_qr(): void
    {
        $qr = $this->buatQrValid();
        $petugas = $this->buatPetugas();
        $scan = $this->scan($qr->payload_signed, $petugas);
        $this->assertSame(202, $scan['http_status']);
        $this->assertFalse($scan['access_granted']);
        $this->assertSame('AKTIF', $qr->fresh()->status_qr);
        $this->assertDatabaseCount('access_logs', 0);

        $hasil = $this->confirm($scan, $petugas);
        $this->assertTrue($hasil['access_granted']);
        $this->assertSame('SUDAH_DIPAKAI', $qr->fresh()->status_qr);
        $this->assertDatabaseHas('access_logs', [
            'qr_ticket_id' => $qr->id, 'petugas_id' => $petugas->id, 'hasil_validasi' => 'BERHASIL',
        ]);
    }

    public function test_scan_kedua_ditolak_dan_tidak_membuat_dua_log_berhasil(): void
    {
        $qr = $this->buatQrValid();
        $petugas = $this->buatPetugas();
        $pertama = $this->scan($qr->payload_signed, $petugas);
        $this->assertTrue($this->confirm($pertama, $petugas)['access_granted']);
        $kedua = $this->scan($qr->payload_signed, $petugas);
        $this->assertFalse($kedua['access_granted']);
        $this->assertSame('QR_TIDAK_AKTIF', $kedua['reason']);
        $this->assertFalse($this->confirm($pertama, $petugas)['access_granted']);
        $this->assertSame(1, AccessLog::where('qr_ticket_id', $qr->id)
            ->where('hasil_validasi', 'BERHASIL')->count());
        $this->assertSame(1, AccessLog::where('qr_ticket_id', $qr->id)
            ->where('hasil_validasi', 'GAGAL')->count());
    }

    public function test_qr_expired_ditolak_tanpa_akses_berhasil(): void
    {
        $qr = $this->buatQrValid();
        $petugas = $this->buatPetugas();
        $qr->update(['waktu_expired' => now()->subMinute()]);
        $hasil = $this->scan($qr->payload_signed, $petugas);
        $this->assertFalse($hasil['access_granted']);
        $this->assertSame('QR_EXPIRED', $hasil['reason']);
        $this->assertSame(0, AccessLog::where('hasil_validasi', 'BERHASIL')->count());
    }

    public function test_signature_palsu_ditolak(): void
    {
        $qr = $this->buatQrValid();
        $petugas = $this->buatPetugas();
        [$encoded, $signature] = explode('.', $qr->payload_signed, 2);
        $signaturePalsu = ($signature[0] === 'a' ? 'b' : 'a').substr($signature, 1);
        $hasil = $this->scan($encoded.'.'.$signaturePalsu, $petugas);
        $this->assertFalse($hasil['access_granted']);
        $this->assertSame('SIGNATURE_TIDAK_VALID', $hasil['reason']);
        $this->assertDatabaseCount('access_logs', 0);
    }

    public function test_petugas_tidak_aktif_ditolak(): void
    {
        $qr = $this->buatQrValid();
        $petugas = $this->buatPetugas(false);
        $hasil = $this->scan($qr->payload_signed, $petugas);
        $this->assertFalse($hasil['access_granted']);
        $this->assertSame('PETUGAS_TIDAK_AKTIF', $hasil['reason']);
        $this->assertSame('AKTIF', $qr->fresh()->status_qr);
        $this->assertDatabaseCount('access_logs', 0);
    }

    public function test_booking_cancelled_ditolak(): void
    {
        $qr = $this->buatQrValid();
        $petugas = $this->buatPetugas();
        $qr->booking->update(['status_booking' => 'CANCELLED']);
        $hasil = $this->scan($qr->payload_signed, $petugas);
        $this->assertFalse($hasil['access_granted']);
        $this->assertSame('BOOKING_BELUM_CONFIRMED', $hasil['reason']);
        $this->assertSame('AKTIF', $qr->fresh()->status_qr);
        $this->assertDatabaseMissing('access_logs', ['qr_ticket_id' => $qr->id, 'hasil_validasi' => 'BERHASIL']);
    }

    public function test_qr_lama_setelah_regenerasi_ditolak(): void
    {
        $qrLama = $this->buatQrValid();
        $qrBaru = app(QrTicketService::class)->regenerate($qrLama->booking);
        $petugas = $this->buatPetugas();
        $hasilLama = $this->scan($qrLama->payload_signed, $petugas);
        $hasilBaru = $this->scan($qrBaru->payload_signed, $petugas);
        $this->assertFalse($hasilLama['access_granted']);
        $this->assertSame('QR_TIDAK_AKTIF', $hasilLama['reason']);
        $this->assertSame(202, $hasilBaru['http_status']);
        $this->assertTrue($this->confirm($hasilBaru, $petugas)['access_granted']);
        $this->assertSame('SUDAH_DIPAKAI', $qrBaru->fresh()->status_qr);
    }

    public function test_format_qr_tidak_valid_ditolak(): void
    {
        $petugas = $this->buatPetugas();
        $hasil = $this->scan('bukan-qr-yang-valid', $petugas);
        $this->assertFalse($hasil['access_granted']);
        $this->assertSame('FORMAT_QR_TIDAK_VALID', $hasil['reason']);
        $this->assertDatabaseCount('access_logs', 0);
    }
}
