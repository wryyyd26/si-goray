@extends('layouts.app')

@section('title', 'Midtrans Snap | MAJA-TIX')

@section('content')
@include('components.navbar')

<main class="snap-detail-page">
    <div class="snap-detail-container">

        <header class="snap-detail-header">
            <span class="snap-detail-eyebrow">
                <span class="material-symbols-rounded" aria-hidden="true">verified_user</span>
                MAJA-TIX · PEMBAYARAN
            </span>
            <h1>Pembayaran <span>Midtrans</span></h1>
            <p>Pilih metode pembayaran melalui jendela resmi Midtrans untuk menyelesaikan pesananmu.</p>
        </header>

        <div class="snap-detail-steps" aria-label="Tahapan pemesanan">
            <span class="snap-detail-step snap-detail-step-done">
                <span class="material-symbols-rounded" aria-hidden="true">check_circle</span>
                Booking
            </span>
            <span class="snap-detail-step snap-detail-step-current" aria-current="step">
                <span class="material-symbols-rounded" aria-hidden="true">payments</span>
                Pembayaran
            </span>
            <span class="snap-detail-step">
                <span class="material-symbols-rounded" aria-hidden="true">confirmation_number</span>
                Verifikasi Tiket
            </span>
        </div>

        <section class="snap-detail-card" aria-labelledby="snap-detail-title">
            <div class="snap-detail-card-heading">
                <div class="snap-detail-card-icon">
                    <span class="material-symbols-rounded" aria-hidden="true">account_balance_wallet</span>
                </div>
                <div>
                    <h2 id="snap-detail-title">Selesaikan pembayaran</h2>
                    <p>Tekan tombol berikut untuk membuka pilihan metode pembayaran.</p>
                </div>
            </div>

            <details class="snap-detail-disclosure">
                <summary>
                    <span class="snap-detail-disclosure-label">
                        <span class="material-symbols-rounded" aria-hidden="true">receipt_long</span>
                        Lihat detail booking
                    </span>
                    <span class="material-symbols-rounded snap-detail-chevron" aria-hidden="true">expand_more</span>
                </summary>
                <div class="snap-detail-info">
                    <div class="snap-detail-row">
                        <span class="snap-detail-label">Nomor booking</span>
                        <strong class="snap-detail-value">{{ $booking->id }}</strong>
                    </div>
                </div>
            </details>

            <div class="snap-detail-action">
                <button type="button" id="open-snap" class="snap-detail-button">
                    <span class="material-symbols-rounded" aria-hidden="true">credit_card</span>
                    Buka Pembayaran Midtrans
                </button>

                <p id="snap-message" class="snap-detail-message" role="status" aria-live="polite">
                    Jika jendela pembayaran belum muncul, tekan tombol di atas.
                </p>

                <form
                    id="snap-sync-form"
                    class="snap-detail-sync-form"
                    method="POST"
                    action="{{ route('booking.payment.sync', ['booking' => $booking->id]) }}"
                >
                    @csrf
                    <button type="submit" class="snap-detail-button snap-detail-button-secondary">
                        <span class="material-symbols-rounded" aria-hidden="true">sync</span>
                        Periksa Status Pembayaran
                    </button>
                </form>
            </div>

            <div class="snap-detail-notice">
                <span class="material-symbols-rounded" aria-hidden="true">info</span>
                <p>
                    Menutup popup atau menerima pesan sukses di browser <strong>tidak otomatis mengaktifkan tiket</strong>.
                    Status booking diperbarui setelah pembayaran diverifikasi oleh server.
                </p>
            </div>
        </section>

        <nav class="snap-detail-footer" aria-label="Navigasi pembayaran">
            <a href="{{ $draftUrl }}" class="snap-detail-back">
                <span class="material-symbols-rounded" aria-hidden="true">confirmation_number</span>
                Lihat Status Booking
            </a>
            <a href="{{ $paymentUrl }}" class="snap-detail-back snap-detail-back-secondary">
                <span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>
                Kembali ke Ringkasan
            </a>
        </nav>
    </div>
</main>

@include('components.footer')

<script
    src="{{ $isProduction ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
    data-client-key="{{ $clientKey }}"
></script>
<script>
(function () {
    const token = @json($snapToken);
    const draftUrl = @json($draftUrl);
    const syncForm = document.getElementById('snap-sync-form');
    const button = document.getElementById('open-snap');
    const message = document.getElementById('snap-message');

    if (!button || !message || !syncForm) return;

    button.addEventListener('click', function () {
        if (!window.snap || typeof window.snap.pay !== 'function') {
            message.textContent = 'Midtrans belum termuat. Periksa koneksi internet dan muat ulang halaman.';
            return;
        }

        window.snap.pay(token, {
            onSuccess: function () {
                // Backend tetap menjadi sumber kebenaran status pembayaran.
                syncForm.submit();
            },
            onPending: function () {
                window.location.assign(draftUrl);
            },
            onError: function () {
                message.textContent = 'Pembayaran belum berhasil. Periksa status booking sebelum mencoba lagi.';
            },
            onClose: function () {
                message.textContent = 'Jendela ditutup. Status booking belum berubah sampai gateway mengonfirmasi pembayaran.';
            }
        });
    });
}());
</script>
@endsection
