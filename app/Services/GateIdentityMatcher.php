<?php

namespace App\Services;

use App\Models\Identity;
use RuntimeException;

/**
 * Pemeriksaan kecocokan NIK terhadap identitas yang terikat pada booking.
 * Service ini tidak memberikan izin masuk atau mengubah status tiket.
 */
class GateIdentityMatcher
{
    public function matches(Identity $identity, string $nik): bool
    {
        if (!preg_match('/\A[0-9]{16}\z/', $nik)) {
            return false;
        }

        $key = config('identity.hash_key');

        if (!is_string($key) || $key === '') {
            throw new RuntimeException('Layanan verifikasi identitas tidak tersedia.');
        }

        $expected = $identity->nik_hash;

        if (!is_string($expected) || !preg_match('/\A[0-9a-f]{64}\z/', $expected)) {
            return false;
        }

        // Sama dengan IdentityService::createIdentity.
        // Tidak membaca nik_enc atau mengirim NIK ke log.
        $actual = hash_hmac('sha256', $nik, $key);

        return hash_equals($expected, $actual);
    }
}
