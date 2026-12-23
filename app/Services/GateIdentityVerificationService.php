<?php

namespace App\Services;

use App\Models\AccessLog;
use App\Models\Booking;
use App\Models\GateIdentityVerification as Verification;
use App\Models\Identity;
use App\Models\PetugasGerbang;
use App\Models\QrTicket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use RuntimeException;

class GateIdentityVerificationService
{
    private const TTL_MINUTES = 2;
    private const MAX_ATTEMPTS = 3;
    private const ATTEMPT_WINDOW_MINUTES = 10;

    public const REJECT_REASONS = [
        'DOKUMEN_TIDAK_SESUAI',
        'DOKUMEN_KURANG',
        'PERLU_PENDAMPING',
        'KATEGORI_RETRIBUSI_PERLU_DITINJAU',
        'PEMERIKSAAN_DIBATALKAN',
    ];

    public const DOCUMENT_TYPES = [
        'KTP_EL', 'IKD', 'KIA', 'KARTU_PELAJAR_DAN_KK', 'WALI_DAN_DOKUMEN_ANAK',
    ];

    public function __construct(
        private QrTicketService $qrTickets,
        private GateIdentityMatcher $matcher,
    ) {}

    public function scan(string $payload, User $user, int $tokenId): array
    {
        $validated = $this->qrTickets->validate($payload);

        return DB::transaction(function () use ($validated, $payload, $user, $tokenId) {
            // Lock booking then QR; same order as ticket regeneration.
            $candidate = $validated['qr_ticket'] ?? null;
            $booking = $candidate ? Booking::query()->lockForUpdate()->find($candidate->booking_id) : null;
            $qr = $candidate ? QrTicket::query()->lockForUpdate()->find($candidate->id) : null;
            $officer = $this->authorizedOfficer($user, $tokenId);
            if (!$officer) {
                return $this->result(403, 'DENIED', 'PETUGAS_TIDAK_AKTIF', 'Hak akses petugas tidak tersedia.');
            }

            if (!$validated['valid']) {
                if ($qr && hash_equals($qr->payload_signed, $payload)) {
                    $this->log($qr, $officer, 'GAGAL', $validated['reason']);
                }
                return $this->result(422, 'DENIED', $validated['reason'], 'Tiket tidak dapat digunakan.');
            }

            if (!$qr || !$booking || !hash_equals($qr->payload_signed, $payload)) {
                return $this->result(409, 'DENIED', 'BOOKING_TIDAK_SESUAI', 'Data tiket berubah.');
            }
            if ($reason = $this->ticketRejection($booking, $qr)) {
                $this->log($qr, $officer, 'GAGAL', $reason);
                return $this->result(409, 'DENIED', $reason, 'Tiket tidak dapat digunakan.');
            }

            // No user/identity/booking IDs taken from the request.
            $identity = Identity::query()->lockForUpdate()->find($booking->identity_id);
            if (!$identity || $identity->user_id !== $booking->user_id) {
                return $this->result(409, 'DENIED', 'IDENTITY_UNAVAILABLE', 'Identitas booking tidak tersedia.');
            }
            if (!($policy = $this->documentPolicy($identity))) {
                return $this->result(503, 'DENIED', 'SERVICE_UNAVAILABLE', 'Data usia tidak dapat diperiksa.');
            }

            // Booking lock serializes all attempts including regenerated QR.
            if ($this->attemptsInWindow($booking) >= self::MAX_ATTEMPTS) {
                return $this->result(429, 'DENIED', 'RATE_LIMITED', 'Batas percobaan tercapai. Hubungi loket.');
            }

            $pending = Verification::query()
                ->where('qr_ticket_id', $qr->id)
                ->where('status', Verification::PENDING)
                ->lockForUpdate()
                ->get();

            foreach ($pending as $session) {
                if ($session->expires_at->lte(now()) || $session->identity_id !== $identity->id) {
                    $this->expire($session, 'SESSION_EXPIRED');
                } elseif ($session->petugas_id === $officer->id && (int) $session->auth_token_id === $tokenId) {
                    return $this->pending($session, $booking, $policy);
                } else {
                    return $this->result(409, 'DENIED', 'SESSION_IN_USE', 'Tiket sedang diperiksa. Tunggu sesi berakhir.');
                }
            }

            $session = new Verification();
            $session->qr_ticket_id = $qr->id;
            $session->identity_id = $identity->id;
            $session->petugas_id = $officer->id;
            $session->auth_token_id = $tokenId;
            $session->status = Verification::PENDING;
            $session->expires_at = min(now()->addMinutes(self::TTL_MINUTES), $qr->waktu_expired);
            $session->save();

            return $this->pending($session, $booking, $policy);
        }, 3);
    }

    public function verify(
        string $verificationId,
        User $user,
        int $tokenId,
        string $documentType,
        string $nik,
        bool $documentChecked,
        bool $categoryChecked,
    ): array {
        return $this->withSession($verificationId, $user, $tokenId,
            function (Verification $session, Booking $booking, QrTicket $qr, PetugasGerbang $officer) use (
                $documentType, $nik, $documentChecked, $categoryChecked
            ) {
                $identity = Identity::query()->lockForUpdate()->find($booking->identity_id);
                if (!$identity || $identity->user_id !== $booking->user_id || !($policy = $this->documentPolicy($identity))) {
                    return $this->result(503, 'DENIED', 'SERVICE_UNAVAILABLE', 'Identitas booking tidak dapat diperiksa.');
                }
                if (!$documentChecked || !$categoryChecked || !in_array($documentType, $policy['allowed_documents'], true)) {
                    return $this->result(422, 'PENDING', 'DOCUMENT_CHECK_REQUIRED', 'Dokumen dan kategori retribusi harus diperiksa.');
                }
                if (!preg_match('/\A[0-9]{16}\z/', $nik)) {
                    return $this->result(422, 'PENDING', 'VALIDATION_FAILED', 'NIK harus berupa 16 digit.');
                }

                $attempts = $this->attemptsInWindow($booking);
                if ($attempts >= self::MAX_ATTEMPTS || $session->attempt_count >= self::MAX_ATTEMPTS) {
                    return $this->close($session, $qr, $officer, Verification::REJECTED, 'RATE_LIMITED', 429);
                }

                try {
                    $matches = $this->matcher->matches($identity, $nik);
                } catch (RuntimeException) {
                    return $this->result(503, 'DENIED', 'SERVICE_UNAVAILABLE', 'Layanan verifikasi identitas tidak tersedia.');
                }

                $session->attempt_count++;
                $session->document_type = $documentType;
                if (!$matches) {
                    $session->reason = 'IDENTITY_MISMATCH';
                    $session->save();
                    $remaining = min(self::MAX_ATTEMPTS - $attempts - 1, self::MAX_ATTEMPTS - $session->attempt_count);
                    if ($remaining <= 0) {
                        return $this->close($session, $qr, $officer, Verification::REJECTED, 'RATE_LIMITED', 429);
                    }
                    return $this->result(422, 'PENDING', 'IDENTITY_MISMATCH', 'Identitas tidak sesuai.', [
                        'attempts_remaining' => $remaining,
                    ]);
                }

                // Booking, QR, session, officer, token and identity remain locked.
                // Check time again before consuming the ticket.
                if (!$this->authorizedOfficer($officer->user, (int) $session->auth_token_id)) {
                    return $this->result(403, 'DENIED', 'FORBIDDEN', 'Hak akses petugas tidak tersedia.');
                }
                if ($session->expires_at->lte(now()) || $qr->waktu_expired->lte(now())) {
                    $this->expire($session, 'SESSION_EXPIRED');
                    return $this->result(410, 'EXPIRED', 'SESSION_EXPIRED', 'Sesi pemeriksaan kedaluwarsa.');
                }
                // Consuming ticket, terminal log and session must all commit together.
                $log = $this->log($qr, $officer, 'BERHASIL', 'IDENTITY_MATCH');
                $qr->update(['status_qr' => 'SUDAH_DIPAKAI']);
                $session->status = Verification::VERIFIED;
                $session->reason = 'IDENTITY_MATCH';
                $session->access_log_id = $log->id;
                $session->verified_at = now();
                $session->save();

                return $this->result(200, 'VERIFIED', 'IDENTITY_MATCH', 'Identitas terverifikasi. Akses diberikan.', [
                    'verification_id' => $session->id,
                ]);
            }
        );
    }

    public function reject(string $verificationId, User $user, int $tokenId, string $reason): array
    {
        if (!in_array($reason, self::REJECT_REASONS, true)) {
            return $this->result(422, 'DENIED', 'VALIDATION_FAILED', 'Alasan penolakan tidak valid.');
        }
        return $this->withSession($verificationId, $user, $tokenId,
            fn (Verification $session, Booking $booking, QrTicket $qr, PetugasGerbang $officer) =>
                $this->close($session, $qr, $officer,
                    $reason === 'DOKUMEN_TIDAK_SESUAI' ? Verification::REJECTED : Verification::DEFERRED,
                    $reason, 200)
        );
    }

    private function withSession(string $id, User $user, int $tokenId, callable $action): array
    {
        // Read IDs first, then lock rows in the same order as scan/regeneration.
        $hint = Verification::query()->find($id);
        $qrHint = $hint ? QrTicket::query()->find($hint->qr_ticket_id) : null;
        if (!$hint || !$qrHint) {
            return $this->result(404, 'DENIED', 'SESSION_NOT_FOUND', 'Sesi tidak tersedia.');
        }

        return DB::transaction(function () use ($hint, $qrHint, $user, $tokenId, $action) {
            $booking = Booking::query()->lockForUpdate()->find($qrHint->booking_id);
            $qr = QrTicket::query()->lockForUpdate()->find($qrHint->id);
            $session = Verification::query()->lockForUpdate()->find($hint->id);
            $officer = $this->authorizedOfficer($user, $tokenId);
            if (!$officer) {
                return $this->result(403, 'DENIED', 'PETUGAS_TIDAK_AKTIF', 'Hak akses petugas tidak tersedia.');
            }
            if (!$session || $session->petugas_id !== $officer->id || (int) $session->auth_token_id !== $tokenId) {
                return $this->result(404, 'DENIED', 'SESSION_NOT_FOUND', 'Sesi tidak tersedia.');
            }
            if ($session->status === Verification::EXPIRED) {
                return $this->result(410, 'EXPIRED', 'SESSION_EXPIRED', 'Sesi pemeriksaan kedaluwarsa.');
            }
            if ($session->status !== Verification::PENDING) {
                return $this->result(409, 'DENIED', 'SESSION_OR_QR_CONFLICT', 'Sesi sudah selesai.');
            }
            if ($session->expires_at->lte(now())) {
                $this->expire($session, 'SESSION_EXPIRED');
                return $this->result(410, 'EXPIRED', 'SESSION_EXPIRED', 'Sesi pemeriksaan kedaluwarsa.');
            }
            if (!$booking || !$qr || $session->qr_ticket_id !== $qr->id || $session->identity_id !== $booking->identity_id
                || $this->ticketRejection($booking, $qr)) {
                $this->expire($session, 'SESSION_OR_QR_CONFLICT');
                return $this->result(409, 'DENIED', 'SESSION_OR_QR_CONFLICT', 'Tiket atau booking tidak tersedia.');
            }
            return $action($session, $booking, $qr, $officer);
        }, 3);
    }

    private function authorizedOfficer(User $user, int $tokenId): ?PetugasGerbang
    {
        $officer = PetugasGerbang::query()->where('user_id', $user->id)->lockForUpdate()->first();
        if (!$officer || !$officer->aktif) {
            return null;
        }
        $token = PersonalAccessToken::query()->lockForUpdate()->find($tokenId);
        if (!$token || $token->tokenable_type !== $user->getMorphClass()
            || (string) $token->tokenable_id !== (string) $user->id
            || $token->name !== 'gate-access' || !$token->can('gate:scan')
            || !$token->expires_at || $token->expires_at->lte(now())) {
            return null;
        }
        $expiration = config('sanctum.expiration');
        if ($expiration && $token->created_at->lte(now()->subMinutes((int) $expiration))) {
            return null;
        }

        return $officer;
    }

    private function ticketRejection(Booking $booking, QrTicket $qr): ?string
    {
        if ($qr->booking_id !== $booking->id || $booking->status_booking !== 'CONFIRMED') {
            return 'BOOKING_BELUM_CONFIRMED';
        }
        if ($qr->status_qr !== 'AKTIF') {
            return 'QR_TIDAK_AKTIF';
        }
        if (!$qr->waktu_expired || $qr->waktu_expired->lte(now())) {
            return 'QR_EXPIRED';
        }
        // Defense in depth: a booking with a successful access must never be reused.
        if (QrTicket::query()->where('booking_id', $booking->id)->where('status_qr', 'SUDAH_DIPAKAI')->exists()) {
            return 'QR_TIDAK_AKTIF';
        }
        return null;
    }

    private function attemptsInWindow(Booking $booking): int
    {
        // Persisted rolling conservative limit: count attempts of sessions whose
        // last update occurred within the window. Terminal updates can extend
        // the cooldown, but re-scan, regeneration or token changes cannot reset it.
        return (int) Verification::query()
            ->whereHas('qrTicket', fn ($query) => $query->where('booking_id', $booking->id))
            ->where('updated_at', '>', now()->subMinutes(self::ATTEMPT_WINDOW_MINUTES))
            ->sum('attempt_count');
    }

    private function documentPolicy(Identity $identity): ?array
    {
        try {
            $value = (string) $identity->tanggal_lahir_enc;
            $dob = CarbonImmutable::createFromFormat('!Y-m-d', $value, 'Asia/Jakarta');
            $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
            if (!$dob || $dob->format('Y-m-d') !== $value || $dob->gt($today)) {
                return null;
            }
            $age = (int) $dob->diffInYears($today);
        } catch (\Throwable) {
            return null;
        }
        // Draft SOP. A photographed document and guardian attestation are
        // operator checks, not independent government verification.
        return match (true) {
            $age < 5 => ['visitor_category' => 'UNDER_5', 'allowed_documents' => ['WALI_DAN_DOKUMEN_ANAK']],
            $age < 17 => ['visitor_category' => 'AGE_5_TO_16', 'allowed_documents' => self::DOCUMENT_TYPES],
            default => ['visitor_category' => 'AGE_17_PLUS', 'allowed_documents' => ['KTP_EL', 'IKD']],
        };
    }

    private function pending(Verification $session, Booking $booking, array $policy): array
    {
        return $this->result(202, 'PENDING', 'IDENTITY_REQUIRED', 'Periksa identitas pengguna tiket.', [
            'verification_id' => $session->id,
            'expires_at' => $session->expires_at->toIso8601String(),
            'booking_type' => $booking->jenis_booking,
            'retribusi_diperlukan' => (bool) $booking->retribusi_diperlukan,
            ...$policy,
        ]);
    }

    private function expire(Verification $session, string $reason): void
    {
        $session->status = Verification::EXPIRED;
        $session->reason = $reason;
        $session->save();
    }

    private function close(Verification $session, QrTicket $qr, PetugasGerbang $officer, string $status, string $reason, int $http): array
    {
        $log = $this->log($qr, $officer, 'GAGAL', $reason);
        $session->status = $status;
        $session->reason = $reason;
        $session->access_log_id = $log->id;
        $session->save();

        return $this->result($http, $status, $reason, 'Akses belum diberikan. Hubungi loket bila diperlukan.', [
            'verification_id' => $session->id,
        ]);
    }

    private function log(QrTicket $qr, PetugasGerbang $officer, string $result, string $reason): AccessLog
    {
        return AccessLog::create([
            'qr_ticket_id' => $qr->id,
            'petugas_id' => $officer->id,
            'waktu_scan' => now(),
            'hasil_validasi' => $result,
            'catatan' => $reason,
        ]);
    }

    private function result(int $http, string $status, string $reason, string $message, array $extra = []): array
    {
        $granted = $status === Verification::VERIFIED;
        return [
            'http_status' => $http,
            'status' => $status,
            'success' => $granted,
            'access_granted' => $granted,
            'hasil' => $granted ? 'BERHASIL' : ($status === Verification::PENDING ? 'PENDING' : 'GAGAL'),
            'reason' => $reason,
            'message' => $message,
            ...$extra,
        ];
    }
}
