@extends('layouts.admin')

@section('title', 'Detail Pembayaran')
@section('page', 'Kelola Pembayaran')

@section('content')

    @php
        /*
    |--------------------------------------------------------------------------
    | STATUS PEMBAYARAN MIDTRANS
    |--------------------------------------------------------------------------
    | Status yang dibaca adalah status lokal dari payment_transactions.
    | Backend Midtrans yang sudah ada bertanggung jawab memperbaruinya.
    */

        $status = strtoupper((string) $payment->status_pembayaran);

        $statusLabel = match ($status) {
            'SUCCESS', 'SETTLEMENT', 'PAID', 'BERHASIL' => 'Berhasil',
            'PENDING', 'MENUNGGU' => 'Menunggu Pembayaran',
            'FAILED', 'DENY', 'GAGAL' => 'Gagal',
            'CANCELLED', 'CANCELED', 'DIBATALKAN' => 'Dibatalkan',
            'EXPIRED', 'KEDALUWARSA' => 'Kedaluwarsa',
            default => $status ?: 'Tidak Diketahui',
        };

        $statusClass = match ($status) {
            'SUCCESS', 'SETTLEMENT', 'PAID', 'BERHASIL' => 'success',
            'PENDING', 'MENUNGGU' => 'warning',
            'EXPIRED', 'KEDALUWARSA' => 'expired',
            'CANCELLED', 'CANCELED', 'DIBATALKAN' => 'cancelled',
            default => 'danger',
        };

        $nominal = (float) $payment->nominal;

        $expiredAt = $expiredAtWib ? $expiredAtWib->translatedFormat('d F Y, H:i') . ' WIB' : '-';

        $createdAt = $createdAtWib ? $createdAtWib->translatedFormat('d F Y, H:i') . ' WIB' : '-';

        $bookingId = $booking->id ?? null;

        $jenisBooking = match (strtoupper((string) ($booking->jenis_booking ?? ''))) {
            'REGULER' => 'Tiket Reguler',
            'EVENT' => !empty($booking->nama_event) ? 'Tiket Event · ' . $booking->nama_event : 'Tiket Event',
            default => 'Tidak tersedia',
        };

        $residencyLabel = !$booking || is_null($booking->status_warga_kota)
            ? 'Belum terverifikasi'
            : ($booking->status_warga_kota ? 'Warga Kota' : 'Non-Warga');
    @endphp

    <div class="payment-page">

        <div class="pg-bar"></div>

        {{-- HEADER --}}
        <div class="sec-bar">

            <div>

                <a href="{{ route('admin.payment.pembayaran') }}" class="payment-action" style="margin-bottom:10px;">
                    <span class="material-symbols-rounded">
                        arrow_back
                    </span>

                    Kembali
                </a>

                <div class="sec-hd">
                    Detail Pembayaran
                </div>

                <div class="sec-sub">
                    Informasi transaksi pembayaran dan registrasi terkait
                </div>

            </div>

        </div>

        <div class="payment-detail-grid">

            {{-- KOLOM UTAMA --}}
            <div>

                {{-- INFORMASI PEMBAYARAN --}}
                <div class="payment-detail-card">

                    <div class="payment-detail-header">

                        <div class="payment-detail-title">

                            <span class="material-symbols-rounded">
                                payments
                            </span>

                            Informasi Pembayaran

                        </div>

                        {{-- STATUS DINAMIS --}}
                        <span id="paymentDetailStatus" class="payment-status {{ $statusClass }}">
                            {{ $statusLabel }}
                        </span>

                    </div>

                    <div class="payment-detail-body">

                        {{-- KODE PEMBAYARAN --}}
                        <div class="payment-detail-row">

                            <div class="payment-detail-label">
                                Kode Pembayaran
                            </div>

                            <div class="payment-detail-value mono" id="detailKodeBayar">
                                {{ $payment->kode_bayar ?: '-' }}
                            </div>

                        </div>

                        {{-- NOMINAL PEMBAYARAN --}}
                        <div class="payment-detail-row">

                            <div class="payment-detail-label">
                                Nominal Pembayaran
                            </div>

                            <div class="payment-detail-value" id="detailNominal">
                                <strong>
                                    Rp {{ number_format($nominal, 0, ',', '.') }}
                                </strong>
                            </div>

                        </div>

                        {{-- METODE PEMBAYARAN --}}
                        <div class="payment-detail-row">

                            <div class="payment-detail-label">
                                Metode Pembayaran
                            </div>

                            <div class="payment-detail-value" id="detailMetode">
                                {{ $methodLabel ?: '-' }}
                            </div>

                        </div>

                        {{-- STATUS PEMBAYARAN --}}
                        <div class="payment-detail-row">

                            <div class="payment-detail-label">
                                Status
                            </div>

                            <div class="payment-detail-value" id="detailStatus">
                                {{ $statusLabel }}
                            </div>

                        </div>

                        {{-- TANGGAL TRANSAKSI --}}
                        <div class="payment-detail-row">

                            <div class="payment-detail-label">
                                Tanggal Transaksi
                            </div>

                            <div class="payment-detail-value" id="detailCreatedAt">
                                {{ $createdAt }}
                            </div>

                        </div>

                        {{-- WAKTU KEDALUWARSA --}}
                        <div class="payment-detail-row">

                            <div class="payment-detail-label">
                                Waktu Kedaluwarsa
                            </div>

                            <div class="payment-detail-value" id="detailExpired">
                                {{ $expiredAt }}
                            </div>

                        </div>

                        {{-- REFERENSI MIDTRANS --}}
                        <div class="payment-detail-row">

                            <div class="payment-detail-label">
                                Payment Gateway Ref
                            </div>

                            <div class="payment-detail-value mono" id="detailGatewayRef">
                                {{ $payment->referensi_gateway ?: '-' }}
                            </div>

                        </div>

                    </div>

                </div>

                {{-- REGISTRASI TERKAIT --}}
                <div class="payment-detail-card">

                    <div class="payment-detail-header">

                        <div class="payment-detail-title">

                            <span class="material-symbols-rounded">
                                confirmation_number
                            </span>

                            Registrasi Terkait

                        </div>

                    </div>

                    <div class="payment-detail-body">

                        <div class="payment-related-box">

                            <div class="payment-related-main">

                                {{-- ID BOOKING --}}
                                <div class="payment-related-code" id="detailRegistration" title="{{ $bookingId ?? '' }}">
                                    {{ $bookingId ? $bookingShort : 'Booking tidak ditemukan' }}
                                </div>

                                @if ($bookingId)
                                    <div class="payment-related-uuid">
                                        UUID: {{ $bookingId }}
                                    </div>
                                @endif

                                {{-- KONTAK PENGUNJUNG (DISAMARKAN) --}}
                                <div class="payment-related-name" id="detailVisitor" title="Kontak disamarkan untuk menjaga privasi">
                                    @if ($visitorMasked)
                                        Pengunjung: <strong>{{ $visitorMasked }}</strong>
                                        <span class="payment-privacy-note">({{ $residencyLabel }})</span>
                                    @else
                                        Pengunjung tidak tersedia
                                    @endif
                                </div>

                                {{-- JENIS BOOKING --}}
                                <div class="payment-related-meta" id="detailRegistrationType">
                                    {{ $jenisBooking }}
                                </div>

                            </div>

                            {{-- TOMBOL DETAIL BOOKING --}}
                            @if ($bookingId)
                                <a href="{{ route('admin.booking.show', [
                                    'booking' => $bookingId,
                                ]) }}"
                                    class="payment-related-link" id="detailRegistrationLink">
                                    Lihat Pemesanan
                                </a>
                            @else
                                <span class="payment-related-link" style="opacity:0.5;cursor:not-allowed;">
                                    Pemesanan Tidak Tersedia
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- SIDEBAR --}}
            <div>

                <div class="payment-detail-card">

                    <div class="payment-detail-header">

                        <div class="payment-detail-title">

                            <span class="material-symbols-rounded">
                                info
                            </span>

                            Informasi

                        </div>

                    </div>

                    <div class="payment-detail-body">

                        <div class="payment-info-notice">

                            <span class="material-symbols-rounded">
                                info
                            </span>

                            <div>
                                Status pembayaran diperoleh dari
                                payment gateway Midtrans melalui
                                callback/webhook.

                                Admin tidak melakukan verifikasi
                                pembayaran secara manual.
                            </div>

                        </div>

                    </div>

                </div>

                {{-- INFORMASI STATUS TRANSAKSI --}}
                <div class="payment-detail-card" style="margin-top:16px;">

                    <div class="payment-detail-header">

                        <div class="payment-detail-title">

                            <span class="material-symbols-rounded">
                                receipt_long
                            </span>

                            Status Transaksi

                        </div>

                    </div>

                    <div class="payment-detail-body">

                        <div class="payment-detail-row">

                            <div class="payment-detail-label">
                                Status Midtrans Tersimpan
                            </div>

                            <div class="payment-detail-value">
                                {{ $status ?: '-' }}
                            </div>

                        </div>

                        <div class="payment-detail-row">

                            <div class="payment-detail-label">
                                Jumlah Percobaan Ulang
                            </div>

                            <div class="payment-detail-value">
                                {{ $payment->jumlah_retry ?? 0 }}
                            </div>

                        </div>

                        <div class="payment-detail-row">

                            <div class="payment-detail-label">
                                ID Transaksi
                            </div>

                            <div class="payment-detail-value mono">
                                {{ $payment->id }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
