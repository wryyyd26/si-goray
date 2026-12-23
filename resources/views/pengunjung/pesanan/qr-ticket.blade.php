@extends('layouts.app')

@section('title', 'QR Tiket | MAJA-TIX')

@section('content')
@include('components.navbar')

<main class="ticket-view-page">
    <div class="ticket-view-container">
        <header class="ticket-view-header">
            <span class="ticket-view-kicker">
                <span class="material-symbols-rounded" aria-hidden="true">confirmation_number</span>
                MAJA-TIX · TIKET DIGITAL
            </span>
            <h1>QR Tiket <span>{{ $jenis }}</span></h1>
            <p>Tunjukkan tiket ini kepada petugas saat memasuki GOR.</p>
        </header>

        <section class="ticket-view-card" aria-labelledby="ticket-view-card-title">
            <div class="ticket-view-card-head">
                <div class="ticket-view-title-group">
                    <div class="ticket-view-icon" aria-hidden="true">
                        <span class="material-symbols-rounded">qr_code_2</span>
                    </div>
                    <div>
                        <span class="ticket-view-subheading">AKSES GOR</span>
                        <h2 id="ticket-view-card-title">Tiket {{ $jenis }}</h2>
                    </div>
                </div>
                <span class="ticket-view-status {{ $qrUsable ? 'is-active' : 'is-inactive' }}">
                    {{ $qrUsable ? 'Siap Dipindai' : 'Tidak Aktif' }}
                </span>
            </div>

            @if ($qrUsable)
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
            @else
                <div class="ticket-view-unavailable" role="status">
                    <span class="material-symbols-rounded" aria-hidden="true">info</span>
                    <p>Tiket QR tidak tersedia, tidak aktif, atau sudah kedaluwarsa. Periksa status booking atau hubungi petugas.</p>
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
                    <strong>{{ $booking->status_booking }}</strong>
                </div>
                @if ($ticket?->waktu_expired)
                    <div>
                        <small>Berlaku Sampai</small>
                        <strong>{{ $ticket->waktu_expired->format('d/m/Y H:i') }}</strong>
                    </div>
                @endif
                @if ($booking->regular_slot_id)
                    <div>
                        <small>Jadwal Reguler</small>
                        <strong>{{ $booking->regularSlot?->tanggal ?? '-' }} · {{ $booking->regularSlot?->jam_mulai ?? '-' }}–{{ $booking->regularSlot?->jam_selesai ?? '-' }}</strong>
                    </div>
                @elseif ($booking->event_schedule_id)
                    <div>
                        <small>Event</small>
                        <strong>{{ $booking->eventSchedule?->event?->nama_event ?? 'Event' }}</strong>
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

            <p class="ticket-view-warning">
                <span class="material-symbols-rounded" aria-hidden="true">shield</span>
                QR bersifat pribadi dan sekali pakai. Jangan bagikan screenshot tiket.
            </p>
        </section>

        <nav class="ticket-view-actions" aria-label="Navigasi tiket">
            <a href="{{ route('home') }}" class="ticket-view-back">
                <span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>
                Kembali ke Beranda
            </a>
        </nav>
    </div>
</main>

@include('components.footer')
@endsection
