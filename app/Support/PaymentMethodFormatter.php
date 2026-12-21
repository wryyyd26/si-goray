<?php

namespace App\Support;

class PaymentMethodFormatter
{
    private const GENERIC_METHODS = [
        '',
        'midtrans',
        'midtrans_snap',
        'snap',
    ];

    /**
     * Mengekstrak kode metode pembayaran (QRIS / nama bank VA / channel)
     * dari respons Status API atau payload callback Midtrans.
     *
     * Hanya mengambil nama channel/bank (tidak pernah mengambil nomor VA
     * atau data sensitif pembayaran).
     */
    public static function extractFromGateway(object|array|null $source): ?string
    {
        if ($source === null) {
            return null;
        }

        $data = is_array($source)
            ? $source
            : json_decode(json_encode($source), true);

        if (!is_array($data)) {
            return null;
        }

        $paymentType = strtolower(trim((string) ($data['payment_type'] ?? '')));
        if ($paymentType === '') {
            return null;
        }

        if ($paymentType === 'qris') {
            return 'qris';
        }

        if ($paymentType === 'echannel') {
            return 'mandiri_va';
        }

        if ($paymentType === 'permata') {
            return 'permata_va';
        }

        if ($paymentType === 'bank_transfer') {
            $vaNumbers = $data['va_numbers'] ?? null;
            if (is_array($vaNumbers) && isset($vaNumbers[0]) && is_array($vaNumbers[0])) {
                $bank = self::sanitizeCode((string) ($vaNumbers[0]['bank'] ?? ''));
                if ($bank !== '') {
                    return str_ends_with($bank, '_va') ? $bank : $bank . '_va';
                }
            }

            if (!empty($data['permata_va_number'])) {
                return 'permata_va';
            }

            return 'bank_transfer';
        }

        if ($paymentType === 'cstore') {
            $store = self::sanitizeCode((string) ($data['store'] ?? ''));

            return $store !== '' ? $store : 'cstore';
        }

        $sanitized = self::sanitizeCode($paymentType);

        return $sanitized !== '' ? $sanitized : null;
    }

    public static function isGeneric(?string $method): bool
    {
        $normalized = strtolower(trim((string) $method));

        return in_array($normalized, self::GENERIC_METHODS, true);
    }

    /**
     * Mengubah kode metode pembayaran database menjadi label yang rapi untuk admin.
     */
    public static function label(?string $method, ?string $status = null): string
    {
        $raw = trim((string) $method);
        if ($raw === '') {
            return '-';
        }

        $normalized = strtolower($raw);
        $statusUpper = strtoupper(trim((string) $status));

        if (in_array($normalized, ['midtrans', 'midtrans_snap', 'snap'], true)) {
            if (in_array($statusUpper, ['PENDING', 'MENUNGGU'], true)) {
                return 'Midtrans (Belum Dipilih)';
            }

            return 'Midtrans Snap';
        }

        $known = match ($normalized) {
            'qris' => 'QRIS',
            'gopay' => 'GoPay',
            'shopeepay' => 'ShopeePay',
            'dana' => 'DANA',
            'ovo' => 'OVO',
            'bank_transfer' => 'Transfer Bank (VA)',
            'bca_va' => 'BCA Virtual Account',
            'bni_va' => 'BNI Virtual Account',
            'bri_va' => 'BRI Virtual Account',
            'mandiri_va', 'echannel' => 'Mandiri Bill / VA',
            'permata_va', 'permata' => 'Permata VA',
            'cimb_va' => 'CIMB Niaga VA',
            'bsi_va' => 'BSI Virtual Account',
            'danamon_va' => 'Danamon VA',
            'seabank_va' => 'SeaBank VA',
            'credit_card' => 'Kartu Kredit',
            'cstore' => 'Gerai Retail',
            'alfamart' => 'Alfamart',
            'indomaret' => 'Indomaret',
            default => null,
        };

        if ($known !== null) {
            return $known;
        }

        if (str_ends_with($normalized, '_va')) {
            $bank = strtoupper(substr($normalized, 0, -3));

            return $bank . ' Virtual Account';
        }

        return ucwords(str_replace(['_', '-'], ' ', $normalized));
    }

    /**
     * Ikon Material Symbols untuk memperjelas jenis kanal pembayaran.
     */
    public static function icon(?string $method): string
    {
        $normalized = strtolower(trim((string) $method));

        if ($normalized === 'qris') {
            return 'qr_code_2';
        }

        if (
            $normalized === 'bank_transfer'
            || $normalized === 'echannel'
            || $normalized === 'permata'
            || str_ends_with($normalized, '_va')
        ) {
            return 'account_balance';
        }

        if (in_array($normalized, ['gopay', 'shopeepay', 'dana', 'ovo'], true)) {
            return 'account_balance_wallet';
        }

        if ($normalized === 'credit_card') {
            return 'credit_card';
        }

        if (in_array($normalized, ['cstore', 'alfamart', 'indomaret'], true)) {
            return 'store';
        }

        return 'payments';
    }

    private static function sanitizeCode(string $value): string
    {
        $clean = preg_replace('/[^a-z0-9_]/', '', strtolower(trim($value)));

        return substr((string) $clean, 0, 50);
    }
}
