<?php

namespace App\Services;

use App\Models\User;

/**
 * Tahap awal scan. Tidak mengizinkan akses atau menghabiskan QR.
 * GateIdentityVerificationService merupakan satu-satunya alur pemberian akses.
 */
class GateAccessService
{
    public function __construct(private GateIdentityVerificationService $verifications) {}

    public function scan(string $payloadSigned, User $user, int $tokenId): array
    {
        return $this->verifications->scan($payloadSigned, $user, $tokenId);
    }
}
