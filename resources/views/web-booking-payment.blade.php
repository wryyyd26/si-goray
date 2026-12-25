@extends('layouts.app')

@section('title', 'Pembayaran Booking | MAJA-TIX')

@section('content')
@include('components.navbar')

<main class="payment-page payment-customer-page">
    <div class="payment-customer-shell">

        {{-- HEADER --}}
        <header class="payment-header payment-customer-header">
            <a href="{{ route('home') }}" class="payment-brand payment-customer-brand">
                <span class="payment-customer-brand-icon" aria-hidden="true">
                    <span class="material-symbols-rounded">confirmation_number</span>
                </span>
                <span>
                    <strong>MAJA-TIX</strong>
                    <small>MAJA-TIX • Reservasi GOR</small>
                </span>
            </a>

            <span class="payment-secure payment-customer-secure">
                <span class="material-symbols-rounded" aria-hidden="true">lock</span>
                Pembayaran melalui Midtrans
            </span>
        </header>

        {{-- INTRO --}}
        <section class="payment-intro payment-customer-intro" aria-labelledby="payment-customer-title">
            <span class="payment-customer-eyebrow">PEMBAYARAN BOOKING</span>
            <h1 id="payment-customer-title">Selesaikan <span>pembayaranmu</span></h1>
            <p>Periksa ringkasan pesanan, lalu lanjutkan ke Midtrans untuk memilih metode pembayaran.</p>
        </section>

        @if (session('error'))
            <div class="payment-alert payment-customer-alert" role="alert">
                <span class="material-symbols-rounded" aria-hidden="true">error</span>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <div class="payment-layout payment-customer-layout">

            {{-- KIRI: RINGKASAN BOOKING --}}
            <section class="order-column" aria-labelledby="payment-order-title">
                <article class="order-card payment-customer-card">
                    <div class="order-card-body payment-customer-order-body">
                        <div class="payment-customer-card-title">
                            <span class="payment-customer-card-icon" aria-hidden="true">
                                <span class="material-symbols-rounded">receipt_long</span>
                            </span>
                            <div>
                                <small>DETAIL PESANAN</small>
                                <h2 id="payment-order-title">Ringkasan Booking</h2>
                            </div>
                        </div>

                        <div class="payment-customer-tags">
                            <span class="payment-customer-tag">
                                <span class="material-symbols-rounded" aria-hidden="true">event</span>
                                {{ $booking->jenis_booking }}
                            </span>
                            @if ($booking->tariff?->jenis_pengunjung === 'WARGA_KOTA')
                                <span class="payment-customer-tag" style="background:#fff7ed;border:1px solid #fdba74;color:#9a3412;">
                                    <span class="material-symbols-rounded" aria-hidden="true">local_offer</span>
                                    Tarif Khusus Warga Kota
                                </span>
                            @endif
                            <span class="payment-customer-tag payment-customer-tag-status">
                                <span class="material-symbols-rounded" aria-hidden="true">info</span>
                                {{ $booking->status_booking }}
                            </span>
                        </div>

                        <div class="payment-customer-facts">
                            @if ($booking->jenis_booking === 'REGULER')
                                <div class="payment-customer-fact">
                                    <span class="payment-customer-fact-icon material-symbols-rounded" aria-hidden="true">calendar_month</span>
                                    <div>
                                        <small>Tanggal Kegiatan</small>
                                        <strong>{{ $booking->regularSlot?->tanggal ?? '-' }}</strong>
                                    </div>
                                </div>
                                <div class="payment-customer-fact">
                                    <span class="payment-customer-fact-icon material-symbols-rounded" aria-hidden="true">schedule</span>
                                    <div>
                                        <small>Waktu Kegiatan</small>
                                        <strong>{{ $booking->regularSlot?->jam_mulai ?? '-' }} – {{ $booking->regularSlot?->jam_selesai ?? '-' }}</strong>
                                    </div>
                                </div>
                            @else
                                <div class="payment-customer-fact">
                                    <span class="payment-customer-fact-icon material-symbols-rounded" aria-hidden="true">celebration</span>
                                    <div>
                                        <small>Nama Event</small>
                                        <strong>{{ $booking->eventSchedule?->event?->nama_event ?? 'Event' }}</strong>
                                    </div>
                                </div>
                                <div class="payment-customer-fact">
                                    <span class="payment-customer-fact-icon material-symbols-rounded" aria-hidden="true">calendar_month</span>
                                    <div>
                                        <small>Tanggal Event</small>
                                        <strong>
                                            {{ $booking->eventSchedule?->tanggal
                                                ? \Illuminate\Support\Carbon::parse($booking->eventSchedule->tanggal)->locale('id')->translatedFormat('d M Y')
                                                : '-' }}
                                        </strong>
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- ID hanya muncul saat pengguna membuka detail. --}}
                        <details class="payment-customer-details">
                            <summary>
                                <span>
                                    <span class="material-symbols-rounded" aria-hidden="true">info</span>
                                    Lihat Detail Booking
                                </span>
                                <span class="material-symbols-rounded payment-customer-chevron" aria-hidden="true">keyboard_arrow_down</span>
                            </summary>
                            <div class="payment-customer-details-body">
                                <span>ID Booking</span>
                                <strong>{{ $booking->id }}</strong>
                            </div>
                        </details>

                        <div class="order-total payment-customer-total">
                            <span>Total pembayaran</span>
                            <strong>Rp {{ number_format($amount, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                </article>
            </section>

            {{-- KANAN: AKSI PEMBAYARAN --}}
            <section class="checkout-column" aria-labelledby="payment-checkout-title">
                <div class="checkout-card payment-customer-card payment-customer-checkout">
                    <div class="payment-customer-card-title">
                        <span class="payment-customer-card-icon" aria-hidden="true">
                            <span class="material-symbols-rounded">verified_user</span>
                        </span>
                        <div>
                            <small>TRANSAKSI AMAN</small>
                            <h2 id="payment-checkout-title">Pembayaran Aman</h2>
                        </div>
                    </div>

                    <p class="payment-customer-description">
                        Pilih metode pembayaran di jendela Midtrans setelah melanjutkan. QRIS dan transfer bank dapat digunakan jika tersedia pada akun merchant.
                    </p>

                    <div class="payment-customer-method-note">
                        <span class="material-symbols-rounded" aria-hidden="true">account_balance_wallet</span>
                        <span>Metode pembayaran dipilih langsung melalui Midtrans.</span>
                    </div>

                    {{-- Route, method, dan CSRF dipertahankan dari Blade lama. --}}
                    <form method="POST" action="{{ route('booking.payment.start', ['booking' => $booking->id]) }}">
                        @csrf
                        <button class="payment-button payment-customer-pay-button" type="submit">
                            <span class="material-symbols-rounded" aria-hidden="true">payments</span>
                            Lanjutkan ke Pembayaran
                            <span class="material-symbols-rounded" aria-hidden="true">arrow_forward</span>
                        </button>
                    </form>

                    <form method="POST" action="{{ route('booking.payment.sync', ['booking' => $booking->id]) }}">
                        @csrf
                        <button type="submit" class="payment-button payment-customer-sync-button">
                            <span class="material-symbols-rounded" aria-hidden="true">sync</span>
                            Periksa Status Pembayaran
                        </button>
                    </form>

                    <div class="payment-customer-security-note">
                        <span class="material-symbols-rounded" aria-hidden="true">shield</span>
                        <p>Booking hanya menjadi <strong>CONFIRMED</strong> setelah pembayaran diverifikasi oleh backend.</p>
                    </div>
                </div>

                <a href="{{ $draftUrl }}" class="payment-customer-back">
                    <span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>
                    Kembali dan lihat status tiket
                </a>
            </section>
        </div>
    </div>
</main>

@include('components.footer')
@endsection
