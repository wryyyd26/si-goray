@extends('layouts.app')

@section('title', 'Detail Booking Reguler | MAJA-TIX')

@section('content')
@include('components.navbar')

@php
    $state = $ticketState ?? app(\App\Support\VisitorTicketStateResolver::class)->resolve($booking);
    $isConfirmed = $state['booking_status'] === 'CONFIRMED';
    $ticketValid = $state['qr_usable'];
    $ticketUsed = $state['is_used'];
    $ticketExpired = $state['is_expired'];
    $heroStateClass = $ticketUsed
        ? 'is-used'
        : ($isConfirmed ? 'is-confirmed' : ($state['booking_status'] === 'DRAFT' ? 'is-draft' : 'is-other'));
    $heroStateLabel = $ticketUsed ? 'Sudah Digunakan' : $state['booking_status_label'];
@endphp

<main class="regular-ticket-page">
    <div class="regular-ticket-container">
        <header class="regular-ticket-hero">
            <div class="regular-ticket-hero-copy">
                <span class="regular-ticket-eyebrow">
                    <span class="material-symbols-rounded" aria-hidden="true">confirmation_number</span>
                    MAJA-TIX • ACTIVITY REGULER
                </span>
                <h1>
                    {{ $ticketUsed ? 'Check-in Reguler' : ($isConfirmed ? 'Tiket Reguler' : 'Detail Booking') }}
                    <span>{{ $ticketUsed ? 'Berhasil' : ($isConfirmed ? 'Terkonfirmasi' : 'Reguler') }}</span>
                </h1>
                <p>
                    {{ $ticketUsed
                        ? 'Tiket reguler kamu telah dipindai petugas gerbang. Selamat berolahraga di GOR Seni Majapahit!'
                        : ($isConfirmed
                            ? 'Tiketmu telah dikonfirmasi. Simpan dan tunjukkan QR saat pemeriksaan di gerbang.'
                            : 'Informasi booking tersimpan. Selesaikan langkah yang tersedia untuk mengaktifkan tiket.') }}
                </p>
            </div>

            <div class="regular-ticket-state {{ $heroStateClass }}">
                <span class="material-symbols-rounded" aria-hidden="true">
                    {{ $ticketUsed ? 'check_circle' : ($isConfirmed ? 'verified' : 'schedule') }}
                </span>
                <span>
                    {{ $heroStateLabel }}
                </span>
            </div>
        </header>

        @if (session('success'))
            <div class="regular-ticket-alert is-success" role="status">
                <span class="material-symbols-rounded" aria-hidden="true">check_circle</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div class="regular-ticket-alert is-error" role="alert">
                <span class="material-symbols-rounded" aria-hidden="true">error</span>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <div class="regular-ticket-layout">
            <!-- INFORMASI RINGKAS -->
            <section class="regular-ticket-card regular-ticket-summary" aria-labelledby="regular-ticket-summary-title">
                <div class="regular-ticket-card-heading">
                    <span class="regular-ticket-card-icon material-symbols-rounded" aria-hidden="true">event_available</span>
                    <div>
                        <span class="regular-ticket-kicker">RINGKASAN KUNJUNGAN</span>
                        <h2 id="regular-ticket-summary-title">Jadwal Kegiatan</h2>
                    </div>
                </div>

                <div class="regular-ticket-overview">
                    <div class="regular-ticket-overview-item">
                        <span class="material-symbols-rounded" aria-hidden="true">calendar_month</span>
                        <div>
                            <small>Tanggal kegiatan</small>
                            <strong>{{ $state['schedule_date_label'] }}</strong>
                        </div>
                    </div>
                    <div class="regular-ticket-overview-item">
                        <span class="material-symbols-rounded" aria-hidden="true">schedule</span>
                        <div>
                            <small>Waktu kegiatan</small>
                            <strong>{{ $state['schedule_time_label'] }}</strong>
                        </div>
                    </div>
                </div>

                <div class="regular-ticket-type-line">
                    <span>Jenis kegiatan</span>
                    <strong>Reguler</strong>
                </div>

                <!-- Nomor booking disembunyikan agar kartu tetap ringkas -->
                <details class="regular-ticket-details">
                    <summary>
                        <span>
                            <span class="material-symbols-rounded" aria-hidden="true">info</span>
                            Lihat Detail Booking
                        </span>
                        <span class="material-symbols-rounded regular-ticket-chevron" aria-hidden="true">expand_more</span>
                    </summary>
                    <div class="regular-ticket-details-body">
                        <div>
                            <small>ID Booking</small>
                            <strong class="regular-ticket-id">{{ $booking->id }}</strong>
                        </div>
                        <div>
                            <small>Status Booking</small>
                            <strong>{{ $state['booking_status_label'] }}</strong>
                        </div>
                    </div>
                </details>
            </section>

            <!-- TINDAKAN BERDASARKAN STATUS -->
            <section class="regular-ticket-card regular-ticket-next" aria-labelledby="regular-ticket-next-title">
                @if ($booking->status_booking === 'DRAFT' && !$booking->retribusi_diperlukan)
                    <div class="regular-ticket-card-heading">
                        <span class="regular-ticket-card-icon material-symbols-rounded" aria-hidden="true">how_to_reg</span>
                        <div>
                            <span class="regular-ticket-kicker">LANGKAH SELANJUTNYA</span>
                            <h2 id="regular-ticket-next-title">Konfirmasi Booking</h2>
                        </div>
                    </div>
                    <p class="regular-ticket-description">
                        Booking warga kota tidak memerlukan pembayaran. Konfirmasikan booking agar tiket dapat diterbitkan.
                    </p>
                    <form method="POST" action="{{ route('reguler.booking.confirm-free', ['booking' => $booking->id]) }}">
                        @csrf
                        <button type="submit" class="regular-ticket-button regular-ticket-button-primary">
                            <span class="material-symbols-rounded" aria-hidden="true">task_alt</span>
                            Konfirmasi Booking Gratis
                        </button>
                    </form>

                @elseif ($booking->status_booking === 'DRAFT' && $booking->retribusi_diperlukan)
                    <div class="regular-ticket-card-heading">
                        <span class="regular-ticket-card-icon material-symbols-rounded" aria-hidden="true">payments</span>
                        <div>
                            <span class="regular-ticket-kicker">LANGKAH SELANJUTNYA</span>
                            <h2 id="regular-ticket-next-title">Selesaikan Pembayaran</h2>
                        </div>
                    </div>
                    <p class="regular-ticket-description">
                        Booking memerlukan pembayaran sebelum tiket dapat diterbitkan.
                    </p>
                    <a class="regular-ticket-button regular-ticket-button-primary" href="{{ route('booking.payment.show', ['booking' => $booking->id]) }}">
                        <span class="material-symbols-rounded" aria-hidden="true">arrow_forward</span>
                        Lanjut ke Pembayaran Midtrans
                    </a>

                @elseif ($booking->status_booking === 'CONFIRMED')
                    @if ($ticketValid)
                        <div class="regular-ticket-card-heading">
                            <span class="regular-ticket-card-icon material-symbols-rounded" aria-hidden="true">qr_code_2</span>
                            <div>
                                <span class="regular-ticket-kicker">TIKET MASUK GOR</span>
                                <h2 id="regular-ticket-next-title">QR Tiket Kamu</h2>
                            </div>
                        </div>
                        <div class="regular-ticket-qr-frame">
                            <img
                                src="{{ route('reguler.booking.qr-image', ['booking' => $booking->id]) }}"
                                alt="QR tiket masuk GOR untuk booking reguler"
                                width="380"
                                height="380"
                                loading="eager"
                                decoding="async"
                                referrerpolicy="no-referrer"
                            >
                        </div>
                        <div class="regular-ticket-qr-meta">
                            <span>Status QR: <strong>{{ $state['ticket_status_label'] }}</strong></span>
                            <span>Berlaku sampai: <strong>{{ $state['expires_at_label'] ?? '-' }}</strong></span>
                        </div>
                        <p class="ticket-live-indicator" role="status" aria-live="polite">
                            <span class="ticket-live-dot" aria-hidden="true"></span>
                            Status diperbarui otomatis saat tiket dipindai petugas
                        </p>
                        <p class="regular-ticket-description regular-ticket-qr-caption">
                            Tunjukkan QR ini kepada petugas gerbang. Tiket hanya dapat digunakan satu kali dan tidak boleh dibagikan.
                        </p>
                    @elseif ($ticketUsed)
                        <div class="regular-ticket-card-heading">
                            <span class="regular-ticket-card-icon material-symbols-rounded" aria-hidden="true">verified</span>
                            <div>
                                <span class="regular-ticket-kicker">BUKTI KUNJUNGAN</span>
                                <h2 id="regular-ticket-next-title">Check-in Berhasil</h2>
                            </div>
                        </div>
                        <div class="ticket-checkin-card" role="status">
                            <div class="ticket-checkin-badge" aria-hidden="true">
                                <span class="material-symbols-rounded">check_circle</span>
                            </div>
                            <h3>Selamat Datang di GOR Seni Majapahit!</h3>
                            <p>
                                Tiket reguler kamu sudah berhasil dipindai petugas gerbang dan telah digunakan untuk akses masuk.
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
                                Pesanan Saya
                            </a>
                            <a href="{{ url('/contact') }}" class="ticket-view-back is-feedback">
                                <span class="material-symbols-rounded" aria-hidden="true">rate_review</span>
                                Beri Saran &amp; Masukan
                            </a>
                        </div>
                    @elseif ($ticketExpired)
                        <div class="regular-ticket-card-heading">
                            <span class="regular-ticket-card-icon material-symbols-rounded" aria-hidden="true">event_busy</span>
                            <div>
                                <span class="regular-ticket-kicker">INFORMASI TIKET</span>
                                <h2 id="regular-ticket-next-title">Tiket Kedaluwarsa</h2>
                            </div>
                        </div>
                        <div class="ticket-expired-card" role="status">
                            <span class="material-symbols-rounded" aria-hidden="true">event_busy</span>
                            <div>
                                <strong>Masa Berlaku Tiket Telah Habis</strong>
                                <p>
                                    Tiket QR ini telah kedaluwarsa{{ $state['expires_at_label'] ? ' pada ' . $state['expires_at_label'] : '' }}
                                    sebelum dipindai di gerbang. Silakan pilih sesi lain di Kalender Reguler.
                                </p>
                            </div>
                        </div>
                    @else
                        <div class="regular-ticket-card-heading">
                            <span class="regular-ticket-card-icon material-symbols-rounded" aria-hidden="true">info</span>
                            <div>
                                <span class="regular-ticket-kicker">INFORMASI TIKET</span>
                                <h2 id="regular-ticket-next-title">QR Tidak Tersedia</h2>
                            </div>
                        </div>
                        <p class="regular-ticket-description">
                            Tiket QR tidak aktif. Periksa halaman Pesanan Saya atau hubungi petugas untuk pemeriksaan.
                        </p>
                    @endif

                @else
                    <div class="regular-ticket-card-heading">
                        <span class="regular-ticket-card-icon material-symbols-rounded" aria-hidden="true">info</span>
                        <div>
                            <span class="regular-ticket-kicker">INFORMASI BOOKING</span>
                            <h2 id="regular-ticket-next-title">Belum Bisa Dilanjutkan</h2>
                        </div>
                    </div>
                    <p class="regular-ticket-description">Booking tidak dapat dilanjutkan dari status saat ini.</p>
                @endif

                @if ($booking->status_booking !== 'CONFIRMED')
                    <p class="regular-ticket-reminder">
                        <span class="material-symbols-rounded" aria-hidden="true">info</span>
                        Booking belum dapat digunakan masuk GOR sebelum status menjadi CONFIRMED.
                    </p>
                @endif
            </section>
        </div>

        <nav class="regular-ticket-footer" aria-label="Navigasi booking reguler">
            <a href="{{ route('activity.reguler') }}" class="regular-ticket-button regular-ticket-button-secondary">
                <span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>
                Kembali ke Kalender Reguler
            </a>
        </nav>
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
