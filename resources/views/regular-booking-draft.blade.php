@extends('layouts.app')

@section('title', 'Detail Booking Reguler | MAJA-TIX')

@section('content')
@include('components.navbar')

<main class="regular-ticket-page">
    <div class="regular-ticket-container">
        <header class="regular-ticket-hero">
            <div class="regular-ticket-hero-copy">
                <span class="regular-ticket-eyebrow">
                    <span class="material-symbols-rounded" aria-hidden="true">confirmation_number</span>
                    MAJA-TIX • ACTIVITY REGULER
                </span>
                <h1>
                    {{ $booking->status_booking === 'CONFIRMED' ? 'Tiket Reguler' : 'Detail Booking' }}
                    <span>{{ $booking->status_booking === 'CONFIRMED' ? 'Terkonfirmasi' : 'Reguler' }}</span>
                </h1>
                <p>
                    {{ $booking->status_booking === 'CONFIRMED'
                        ? 'Tiketmu telah dikonfirmasi. Simpan dan tunjukkan QR saat pemeriksaan di gerbang.'
                        : 'Informasi booking tersimpan. Selesaikan langkah yang tersedia untuk mengaktifkan tiket.' }}
                </p>
            </div>

            <div class="regular-ticket-state {{ $booking->status_booking === 'CONFIRMED' ? 'is-confirmed' : ($booking->status_booking === 'DRAFT' ? 'is-draft' : 'is-other') }}">
                <span class="material-symbols-rounded" aria-hidden="true">
                    {{ $booking->status_booking === 'CONFIRMED' ? 'verified' : 'schedule' }}
                </span>
                <span>
                    {{ $booking->status_booking === 'CONFIRMED' ? 'CONFIRMED' : $booking->status_booking }}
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
                            <strong>{{ $booking->regularSlot?->tanggal ?? '-' }}</strong>
                        </div>
                    </div>
                    <div class="regular-ticket-overview-item">
                        <span class="material-symbols-rounded" aria-hidden="true">schedule</span>
                        <div>
                            <small>Waktu kegiatan</small>
                            <strong>
                                {{ $booking->regularSlot?->jam_mulai ?? '-' }}
                                – {{ $booking->regularSlot?->jam_selesai ?? '-' }}
                            </strong>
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
                            <strong>{{ $booking->status_booking }}</strong>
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
                    @php
                        $ticket = $booking->activeQrTicket;
                        $ticketValid = $ticket && $ticket->waktu_expired && $ticket->waktu_expired->isFuture();
                    @endphp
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
                            <span>Status QR: <strong>{{ $ticket->status_qr }}</strong></span>
                            <span>Berlaku sampai: <strong>{{ $ticket->waktu_expired->format('d-m-Y H:i') }}</strong></span>
                        </div>
                        <p class="regular-ticket-description regular-ticket-qr-caption">
                            Tunjukkan QR ini kepada petugas gerbang. Tiket hanya dapat digunakan satu kali dan tidak boleh dibagikan.
                        </p>
                    @else
                        <div class="regular-ticket-card-heading">
                            <span class="regular-ticket-card-icon material-symbols-rounded" aria-hidden="true">info</span>
                            <div>
                                <span class="regular-ticket-kicker">INFORMASI TIKET</span>
                                <h2 id="regular-ticket-next-title">QR Tidak Tersedia</h2>
                            </div>
                        </div>
                        <p class="regular-ticket-description">
                            Tiket QR tidak aktif atau sudah kedaluwarsa. Hubungi petugas untuk pemeriksaan.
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

@include('components.footer')
@endsection
