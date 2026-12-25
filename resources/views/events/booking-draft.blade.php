
@extends('layouts.app')

@section('title', 'Status Booking Event | MAJA-TIX')

@section('content')
@include('components.navbar')

@php
    $state = $ticketState ?? app(\App\Support\VisitorTicketStateResolver::class)->resolve($booking);
    $schedule = $booking->eventSchedule;

    $eventName = $state['activity_title'];
    $dateLabel = $state['schedule_date_label'];
    $timeLabel = $state['schedule_time_label'];

    $status = $state['booking_status'];

    $isConfirmed = $status === 'CONFIRMED';
    $isDraft = $status === 'DRAFT';

    $ticket = $state['ticket'];
    $ticketValid = $state['qr_usable'];
    $ticketUsed = $state['is_used'];
    $ticketExpired = $state['is_expired'];

    $statusLabel = $ticketUsed ? 'Sudah Digunakan' : $state['booking_status_label'];

    $statusClass = $isConfirmed
        ? 'is-success'
        : ($isDraft ? 'is-pending' : 'is-neutral');
@endphp

<main class="booking-page booking-result-page">

    <div class="booking-container">

        <!-- HEADER -->
        <header class="booking-header">

            <a href="{{ route('events.index') }}" class="booking-back">
                &larr; Kembali ke Daftar Event
            </a>

            <h1>
                {{ $ticketUsed ? 'Check-in Event Berhasil' : ($isConfirmed ? 'Booking Terkonfirmasi' : 'Booking Tercatat') }}
            </h1>

            <p>
                {{ $ticketUsed
                    ? 'Tiket event kamu telah dipindai di gerbang. Selamat menikmati acara di GOR Seni Majapahit!'
                    : ($isConfirmed
                        ? 'Booking event kamu telah dikonfirmasi. Periksa informasi tiket berikut sebelum berkunjung.'
                        : 'Booking berhasil dibuat. Silakan periksa informasi dan selesaikan proses pemesanan berikut.') }}
            </p>

        </header>

        <!-- MAIN CONTENT -->
        <div class="booking-content">

            <!-- KARTU RINGKASAN BOOKING -->
            <section class="booking-event-info">

                <div class="booking-event-text">

                    <span class="booking-result-kicker">
                        RINGKASAN PEMESANAN
                    </span>

                    <h2>{{ $eventName }}</h2>

                    <p>
                        Berikut merupakan informasi booking event
                        yang telah kamu buat melalui MAJA-TIX.
                    </p>

                </div>

                <!-- DETAIL BOOKING -->
                <div class="booking-summary-list">

                    <div class="booking-summary-row">
                        <span>Nomor Booking</span>
                        <strong>{{ $booking->id }}</strong>
                    </div>

                    <div class="booking-summary-row">
                        <span>Jenis Kegiatan</span>
                        <strong>Event</strong>
                    </div>

                    <div class="booking-summary-row">
                        <span>Nama Event</span>
                        <strong>{{ $eventName }}</strong>
                    </div>

                    <div class="booking-summary-row">
                        <span>Tanggal Event</span>
                        <strong>{{ $dateLabel }}</strong>
                    </div>

                    <div class="booking-summary-row">
                        <span>Waktu Event</span>
                        <strong>{{ $timeLabel }}</strong>
                    </div>

                </div>

                <!-- STATUS BOOKING -->
                <div class="booking-price">

                    <span>Status Booking</span>

                    <strong>
                        <span class="booking-status-chip {{ $statusClass }}">
                            {{ $statusLabel }}
                        </span>
                    </strong>

                </div>

            </section>


            <!-- KARTU STATUS DAN TIKET -->
            <section class="booking-form-section">

                <h2>Informasi Tiket</h2>

                <!-- PESAN SUKSES -->
                @if (session('success'))
                    <div class="booking-flash is-success" role="status">
                        {{ session('success') }}
                    </div>
                @endif

                <!-- PESAN ERROR -->
                @if (session('error'))
                    <div class="booking-flash is-error" role="alert">
                        {{ session('error') }}
                    </div>
                @endif


                <!-- KONDISI BOOKING CONFIRMED -->
                @if ($isConfirmed)

                    @if ($ticketValid)

                        <div class="booking-ticket-status">

                            <span class="booking-status-chip is-success">
                                QR TIKET AKTIF
                            </span>

                            <p>
                                Berlaku sampai
                                <strong>
                                    {{ $state['expires_at_label'] ?? '-' }}
                                </strong>
                            </p>

                        </div>

                        <!-- QR TICKET -->
                        <div class="booking-qr-wrap">

                            <img
                                src="{{ route('events.booking.qr-image', ['booking' => $booking->id]) }}"
                                alt="QR tiket event MAJA-TIX"
                                width="380"
                                height="380"
                                loading="eager"
                                decoding="async"
                                referrerpolicy="no-referrer"
                                class="booking-qr-image"
                            >

                            <p class="booking-qr-caption">
                                Tunjukkan QR Code ini kepada petugas
                                gerbang ketika akan memasuki area GOR.
                            </p>

                            <p class="ticket-live-indicator" role="status" aria-live="polite">
                                <span class="ticket-live-dot" aria-hidden="true"></span>
                                Status diperbarui otomatis saat tiket dipindai petugas
                            </p>

                        </div>

                        <p class="booking-note">
                            Perhatian: Tiket QR bersifat sekali pakai.
                            Jangan membagikan atau memperlihatkan QR
                            kepada orang lain.
                        </p>

                    @elseif ($ticketUsed)

                        <div class="ticket-checkin-card" role="status">
                            <div class="ticket-checkin-badge" aria-hidden="true">
                                <span class="material-symbols-rounded">check_circle</span>
                            </div>
                            <h3>Check-in Berhasil!</h3>
                            <p>
                                Tiket event kamu telah dipindai dan diverifikasi oleh petugas gerbang.
                                Selamat menikmati kegiatan di <strong>GOR Seni Majapahit</strong>.
                            </p>
                            @if ($state['scanned_at_label'])
                                <div class="ticket-checkin-time">
                                    <span class="material-symbols-rounded" aria-hidden="true">schedule</span>
                                    <span>Waktu Masuk: <strong>{{ $state['scanned_at_label'] }}</strong></span>
                                </div>
                            @endif
                        </div>

                        <div class="ticket-checkin-links">
                            <a href="{{ route('pengunjung.pesanan.index') }}" class="ticket-view-back">
                                <span class="material-symbols-rounded" aria-hidden="true">receipt_long</span>
                                Lihat Pesanan Saya
                            </a>
                            <a href="{{ url('/contact') }}" class="ticket-view-back is-feedback">
                                <span class="material-symbols-rounded" aria-hidden="true">rate_review</span>
                                Beri Saran &amp; Masukan
                            </a>
                        </div>

                    @elseif ($ticketExpired)

                        <div class="ticket-expired-card" role="status">
                            <span class="material-symbols-rounded" aria-hidden="true">event_busy</span>
                            <div>
                                <strong>Masa Berlaku Tiket Telah Habis</strong>
                                <p>
                                    Tiket QR ini telah kedaluwarsa{{ $state['expires_at_label'] ? ' pada ' . $state['expires_at_label'] : '' }}
                                    sebelum dipindai di gerbang.
                                </p>
                            </div>
                        </div>

                    @else

                        <div class="booking-message is-warning">
                            Tiket QR tidak aktif. Silakan periksa halaman Pesanan Saya atau hubungi petugas.
                        </div>

                    @endif


                <!-- KONDISI BOOKING DRAFT BERBAYAR -->
                @elseif ($isDraft && $booking->retribusi_diperlukan)

                    <p>
                        Booking kamu memerlukan pembayaran retribusi
                        sebelum tiket dapat diterbitkan.
                    </p>

                    <a
                        href="{{ route('booking.payment.show', ['booking' => $booking->id]) }}"
                        class="booking-submit booking-submit-link"
                    >
                        Lanjutkan Pembayaran Midtrans
                    </a>


                <!-- KONDISI BOOKING DRAFT GRATIS -->
                @elseif ($isDraft && !$booking->retribusi_diperlukan)

                    <p>
                        Booking ini tidak memerlukan pembayaran.
                        Silakan konfirmasi untuk menerbitkan tiket QR.
                    </p>

                    <form
                        method="POST"
                        action="{{ route('events.booking.confirm-free', ['booking' => $booking->id]) }}"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="booking-submit"
                        >
                            Konfirmasi Booking Gratis
                        </button>

                    </form>


                <!-- STATUS LAINNYA -->
                @else

                    <div class="booking-message is-warning">
                        Booking tidak dapat dilanjutkan dari status
                        saat ini. Silakan hubungi petugas untuk
                        mendapatkan informasi lebih lanjut.
                    </div>

                @endif

                <!-- INFORMASI TAMBAHAN -->
                @if (!$isConfirmed)

                    <p class="booking-note">
                        Booking belum dapat digunakan untuk memasuki
                        GOR sebelum status berubah menjadi
                        <strong>CONFIRMED</strong>.
                    </p>

                @endif

                <!-- KEMBALI KE EVENT -->
                <a
                    href="{{ route('events.index') }}"
                    class="booking-result-back"
                >
                    Kembali ke Daftar Event
                </a>

            </section>

        </div>

    </div>

</main>

@if ($ticketValid)
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const statusUrl = @json(route('pengunjung.booking.ticket-status', ['booking' => $booking->id]));
        let attempts = 0;
        const maxAttempts = 150;
        let timer = null;

        async function checkTicketStatus() {
            if (document.hidden) return;
            attempts += 1;
            if (attempts > maxAttempts) {
                if (timer) clearInterval(timer);
                return;
            }
            try {
                const res = await fetch(statusUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    cache: 'no-store',
                });
                if (!res.ok) {
                    if (res.status === 401 || res.status === 403 || res.status === 404) {
                        if (timer) clearInterval(timer);
                    }
                    return;
                }
                const data = await res.json();
                if (data && data.state && data.state !== 'active') {
                    if (timer) clearInterval(timer);
                    window.location.reload();
                }
            } catch (_) {}
        }

        timer = setInterval(checkTicketStatus, 4000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) checkTicketStatus();
        });
    });
</script>
@endif

@include('components.footer')

@endsection
