@extends('layouts.app')

@section('title', 'QR Tiket | MAJA-TIX')

@section('content')
@include('components.navbar')

@php
    $state = $ticketState ?? app(\App\Support\VisitorTicketStateResolver::class)->resolve($booking);
    $qrState = $state['state'];
    $isUsed = $state['is_used'];
    $isExpired = $state['is_expired'];
    $isActive = $state['qr_usable'];

    $statusBadgeClass = match ($qrState) {
        'active' => 'is-active',
        'used' => 'is-used',
        'expired' => 'is-expired',
        default => 'is-inactive',
    };
@endphp

<main class="ticket-view-page">
    <div class="ticket-view-container">
        <header class="ticket-view-header">
            <span class="ticket-view-kicker">
                <span class="material-symbols-rounded" aria-hidden="true">confirmation_number</span>
                MAJA-TIX · TIKET DIGITAL
            </span>
            @if ($isUsed)
                <h1>Bukti <span>Check-in GOR</span></h1>
                <p>Tiket Anda telah berhasil dipindai petugas gerbang. Selamat beraktivitas di GOR Seni Majapahit!</p>
            @else
                <h1>QR Tiket <span>{{ $jenis }}</span></h1>
                <p>Tunjukkan tiket ini kepada petugas saat memasuki GOR.</p>
            @endif
        </header>

        <section class="ticket-view-card" aria-labelledby="ticket-view-card-title">
            <div class="ticket-view-card-head">
                <div class="ticket-view-title-group">
                    <div class="ticket-view-icon {{ $isUsed ? 'is-used' : '' }}" aria-hidden="true">
                        <span class="material-symbols-rounded">{{ $isUsed ? 'verified' : 'qr_code_2' }}</span>
                    </div>
                    <div>
                        <span class="ticket-view-subheading">AKSES GOR</span>
                        <h2 id="ticket-view-card-title">{{ $state['is_event'] ? $state['activity_title'] : 'Tiket ' . $jenis }}</h2>
                    </div>
                </div>
                <span class="ticket-view-status {{ $statusBadgeClass }}">
                    {{ $state['ticket_status_label'] }}
                </span>
            </div>

            @if ($isActive)
                <div class="ticket-view-qr-box">
                    <img
                        src="{{ $qrImageUrl }}"
                        alt="QR tiket masuk GOR, perlihatkan kepada petugas"
                        width="300"
                        height="300"
                        decoding="async"
                        loading="eager"
                        referrerpolicy="no-referrer"
                    >
                </div>
                <p class="ticket-view-scan-help">Arahkan QR ke kamera pemindai petugas gerbang.</p>
                <p class="ticket-live-indicator" role="status" aria-live="polite">
                    <span class="ticket-live-dot" aria-hidden="true"></span>
                    Status diperbarui otomatis saat tiket dipindai petugas
                </p>
            @elseif ($isUsed)
                <div class="ticket-checkin-card" role="status">
                    <div class="ticket-checkin-badge" aria-hidden="true">
                        <span class="material-symbols-rounded">check_circle</span>
                    </div>
                    <h3>Check-in Berhasil!</h3>
                    <p>
                        Tiket Anda telah terverifikasi dan digunakan untuk memasuki area
                        <strong>GOR Seni Majapahit</strong>.
                    </p>
                    @if ($state['scanned_at_label'])
                        <div class="ticket-checkin-time">
                            <span class="material-symbols-rounded" aria-hidden="true">schedule</span>
                            <span>Waktu Masuk: <strong>{{ $state['scanned_at_label'] }}</strong></span>
                        </div>
                    @endif
                </div>
            @elseif ($isExpired)
                <div class="ticket-expired-card" role="status">
                    <span class="material-symbols-rounded" aria-hidden="true">event_busy</span>
                    <div>
                        <strong>Masa Berlaku Tiket Telah Habis</strong>
                        <p>
                            Tiket QR ini telah kedaluwarsa{{ $state['expires_at_label'] ? ' pada ' . $state['expires_at_label'] : '' }}
                            sebelum dipindai di gerbang. Silakan buat pemesanan baru untuk jadwal berikutnya.
                        </p>
                    </div>
                </div>
            @else
                <div class="ticket-view-unavailable" role="status">
                    <span class="material-symbols-rounded" aria-hidden="true">info</span>
                    <p>Tiket QR belum tersedia atau booking dalam status {{ $state['booking_status_label'] }}. Periksa kembali daftar pesanan Anda atau hubungi petugas.</p>
                </div>
            @endif

            <div class="ticket-view-divider" aria-hidden="true"></div>

            <div class="ticket-view-facts">
                <div>
                    <small>Jenis Kegiatan</small>
                    <strong>{{ $jenis }}</strong>
                </div>
                <div>
                    <small>Status Booking</small>
                    <strong>{{ $state['booking_status_label'] }}</strong>
                </div>

                @if ($isUsed && $state['scanned_at_label'])
                    <div>
                        <small>Waktu Check-in</small>
                        <strong>{{ $state['scanned_at_label'] }}</strong>
                    </div>
                @elseif ($state['expires_at_label'])
                    <div>
                        <small>Berlaku Sampai</small>
                        <strong>{{ $state['expires_at_label'] }}</strong>
                    </div>
                @endif

                @if ($state['is_regular'])
                    <div>
                        <small>Jadwal Reguler</small>
                        <strong>{{ $state['schedule_date_label'] }} &middot; {{ $state['schedule_time_label'] }}</strong>
                    </div>
                @elseif ($state['is_event'])
                    <div>
                        <small>Jadwal Event</small>
                        <strong>{{ $state['schedule_date_label'] }} &middot; {{ $state['schedule_time_label'] }}</strong>
                    </div>
                @endif
            </div>

            <details class="ticket-view-details">
                <summary>
                    Lihat Nomor Booking
                    <span class="material-symbols-rounded" aria-hidden="true">expand_more</span>
                </summary>
                <p>{{ $booking->id }}</p>
            </details>

            @if ($isUsed)
                <p class="ticket-view-warning is-used">
                    <span class="material-symbols-rounded" aria-hidden="true">verified_user</span>
                    Tiket sekali pakai ini telah selesai digunakan dan tercatat dalam sistem gerbang MAJA-TIX.
                </p>
            @else
                <p class="ticket-view-warning">
                    <span class="material-symbols-rounded" aria-hidden="true">shield</span>
                    QR bersifat pribadi dan sekali pakai. Jangan bagikan screenshot tiket.
                </p>
            @endif
        </section>

        <nav class="ticket-view-actions" aria-label="Navigasi tiket">
            <a href="{{ route('pengunjung.pesanan.index') }}" class="ticket-view-back">
                <span class="material-symbols-rounded" aria-hidden="true">receipt_long</span>
                Pesanan Saya
            </a>
            <a href="{{ route('home') }}" class="ticket-view-back is-outline">
                <span class="material-symbols-rounded" aria-hidden="true">home</span>
                Beranda
            </a>
            @if ($isUsed)
                <a href="{{ url('/contact') }}" class="ticket-view-back is-feedback">
                    <span class="material-symbols-rounded" aria-hidden="true">rate_review</span>
                    Beri Saran &amp; Masukan
                </a>
            @endif
        </nav>
    </div>
</main>

@if ($isActive)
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
            } catch (_) {
                // Abaikan gangguan jaringan sementara, coba lagi pada interval berikutnya.
            }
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
