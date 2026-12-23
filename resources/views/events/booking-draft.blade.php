
@extends('layouts.app')

@section('title', 'Status Booking Event | MAJA-TIX')

@section('content')
@include('components.navbar')

@php
    $schedule = $booking->eventSchedule;

    $eventName = $schedule?->event?->nama_event ?? 'Event';

    $scheduleDate = $schedule?->tanggal;
    $dateLabel = $scheduleDate
        ? \Illuminate\Support\Carbon::parse($scheduleDate)->format('d-m-Y')
        : '-';

    $startTime = $schedule?->jam_mulai;
    $endTime = $schedule?->jam_selesai;

    $timeLabel = $startTime
        ? substr((string) $startTime, 0, 5)
        : '-';

    if ($startTime && $endTime) {
        $timeLabel = substr((string) $startTime, 0, 5)
            . ' - '
            . substr((string) $endTime, 0, 5);
    }

    $status = (string) $booking->status_booking;

    $isConfirmed = $status === 'CONFIRMED';
    $isDraft = $status === 'DRAFT';

    $ticket = $booking->activeQrTicket;

    $ticketValid = $ticket
        && $ticket->waktu_expired
        && $ticket->waktu_expired->isFuture();

    $statusLabel = match ($status) {
        'CONFIRMED' => 'Terkonfirmasi',
        'DRAFT' => 'Menunggu Konfirmasi',
        'CANCELLED', 'CANCELED' => 'Dibatalkan',
        'EXPIRED' => 'Kedaluwarsa',
        'FAILED' => 'Gagal',
        default => ucwords(strtolower(str_replace('_', ' ', $status))),
    };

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
                {{ $isConfirmed ? 'Booking Terkonfirmasi' : 'Booking Tercatat' }}
            </h1>

            <p>
                {{ $isConfirmed
                    ? 'Booking event kamu telah dikonfirmasi. Periksa informasi tiket berikut sebelum berkunjung.'
                    : 'Booking berhasil dibuat. Silakan periksa informasi dan selesaikan proses pemesanan berikut.' }}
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
                        <strong>{{ $timeLabel }} WIB</strong>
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
                                    {{ $ticket->waktu_expired->format('d-m-Y H:i') }}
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

                        </div>

                        <p class="booking-note">
                            Perhatian: Tiket QR bersifat sekali pakai.
                            Jangan membagikan atau memperlihatkan QR
                            kepada orang lain.
                        </p>

                    @else

                        <div class="booking-message is-warning">
                            Tiket QR tidak aktif atau sudah kedaluwarsa.
                            Silakan hubungi petugas untuk mendapatkan
                            pemeriksaan lebih lanjut.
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

@include('components.footer')

@endsection
