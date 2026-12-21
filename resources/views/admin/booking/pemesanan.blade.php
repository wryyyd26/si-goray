@extends('layouts.admin')

@section('title', 'Kelola Pemesanan')
@section('page', 'Kelola Pemesanan')

@section('content')

<div class="booking-page">

    {{-- HEADER --}}
    <div class="booking-page-header">
        <div>
            <h1>Kelola Pemesanan</h1>
            <p>
                Pantau seluruh booking reguler dan event,
                pembayaran, tiket QR, serta riwayat akses.
            </p>
        </div>
    </div>

    {{-- STATISTICS --}}
    <div class="booking-stats">

        <div class="booking-stat-card">
            <div class="booking-stat-icon red">
                <span class="material-symbols-rounded">
                    receipt_long
                </span>
            </div>

            <div>
                <span>Total Booking</span>
                <strong>
                    {{ number_format($statistics['total']) }}
                </strong>
            </div>
        </div>

        <div class="booking-stat-card">
            <div class="booking-stat-icon gold">
                <span class="material-symbols-rounded">
                    calendar_today
                </span>
            </div>

            <div>
                <span>Booking Reguler</span>
                <strong>
                    {{ number_format($statistics['regular']) }}
                </strong>
            </div>
        </div>

        <div class="booking-stat-card">
            <div class="booking-stat-icon green">
                <span class="material-symbols-rounded">
                    event
                </span>
            </div>

            <div>
                <span>Booking Event</span>
                <strong>
                    {{ number_format($statistics['event']) }}
                </strong>
            </div>
        </div>

        <div class="booking-stat-card">
            <div class="booking-stat-icon navy">
                <span class="material-symbols-rounded">
                    payments
                </span>
            </div>

            <div>
                <span>Sudah Bayar</span>
                <strong>
                    {{ number_format($statistics['paid']) }}
                </strong>
            </div>
        </div>
    </div>

    {{-- FILTER --}}
    <div class="dashboard-card booking-filter-card">

        <div class="booking-filter-header">
            <div>
                <h3>
                    <span class="material-symbols-rounded">
                        filter_alt
                    </span>
                    Filter Pemesanan
                </h3>
                <p>
                    Gunakan filter untuk menemukan booking tertentu.
                </p>
            </div>

            <a href="{{ route('admin.booking.pemesanan') }}" class="booking-reset-btn">
                <span class="material-symbols-rounded">
                    restart_alt
                </span>
                Reset
            </a>
        </div>

        <form method="GET" action="{{ route('admin.booking.pemesanan') }}" class="booking-filter-form">

            <div class="booking-filter-group search">
                <label for="search">
                    Cari Booking
                </label>

                <div class="booking-input-wrapper">
                    <span class="material-symbols-rounded">
                        search
                    </span>

                    <input type="text" id="search" name="search" value="{{ $filters['search'] }}"
                        placeholder="ID booking, kode bayar, event, atau email/no. HP...">
                </div>
            </div>

            <div class="booking-filter-group">
                <label for="type">
                    Jenis
                </label>

                <select id="type" name="type" class="booking-select">
                    <option value="all" {{ $filters['type'] === 'all' ? 'selected' : '' }}>
                        Semua
                    </option>

                    <option value="regular" {{ $filters['type'] === 'regular' ? 'selected' : '' }}>
                        Reguler
                    </option>

                    <option value="event" {{ $filters['type'] === 'event' ? 'selected' : '' }}>
                        Event
                    </option>
                </select>
            </div>

            <div class="booking-filter-group">
                <label for="payment_status">
                    Pembayaran
                </label>

                <select id="payment_status" name="payment_status" class="booking-select">
                    <option value="all">Semua</option>

                    <option value="free" {{ $filters['payment_status'] === 'free' ? 'selected' : '' }}>
                        Gratis
                    </option>

                    <option value="paid" {{ $filters['payment_status'] === 'paid' ? 'selected' : '' }}>
                        Sudah Bayar
                    </option>

                    <option value="pending" {{ $filters['payment_status'] === 'pending' ? 'selected' : '' }}>
                        Menunggu
                    </option>

                    <option value="failed" {{ $filters['payment_status'] === 'failed' ? 'selected' : '' }}>
                        Gagal
                    </option>
                </select>
            </div>

            <div class="booking-filter-group">
                <label for="qr_status">
                    QR
                </label>

                <select id="qr_status" name="qr_status" class="booking-select">
                    <option value="all">Semua</option>

                    <option value="active" {{ $filters['qr_status'] === 'active' ? 'selected' : '' }}>
                        Aktif
                    </option>

                    <option value="used" {{ $filters['qr_status'] === 'used' ? 'selected' : '' }}>
                        Sudah Digunakan
                    </option>

                    <option value="none" {{ $filters['qr_status'] === 'none' ? 'selected' : '' }}>
                        Belum Ada
                    </option>
                </select>
            </div>

            <div class="booking-filter-group">
                <label for="visit_date">
                    Tanggal Kunjungan
                </label>

                <input type="date" id="visit_date" name="visit_date" value="{{ $filters['visit_date'] }}"
                    class="booking-date-input">
            </div>

            <div class="booking-filter-submit">
                <button type="submit" class="booking-btn booking-btn-primary">
                    <span class="material-symbols-rounded">
                        search
                    </span>
                    Terapkan
                </button>
            </div>

        </form>
    </div>

    {{-- TABLE --}}
    <div class="dashboard-card booking-table-card">

        <div class="booking-table-header">
            <div>
                <h3>
                    <span class="material-symbols-rounded">
                        list_alt
                    </span>
                    Daftar Pemesanan
                </h3>

                <p>
                    {{ number_format($bookings->total(), 0, ',', '.') }} pemesanan ditemukan
                </p>
            </div>
        </div>

        <div class="booking-table-wrapper">

            <table class="booking-table">

                <thead>
                    <tr>
                        <th class="booking-table-number">No.</th>
                        <th>ID Booking</th>
                        <th>Pemesan</th>
                        <th>Jadwal Kunjungan</th>
                        <th>Pembayaran</th>
                        <th>Status QR</th>
                        <th>Dibuat (WIB)</th>
                        <th class="booking-table-action">Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($bookings as $booking)
                    @php
                        $residencyLabel = is_null($booking['is_warga_kota'])
                            ? 'Belum terverifikasi'
                            : ($booking['is_warga_kota'] ? 'Warga Kota' : 'Non-Warga');
                    @endphp
                    <tr>

                        {{-- NOMOR URUT --}}
                        <td class="booking-table-number">
                            {{ $bookings->firstItem() + $loop->index }}
                        </td>

                        {{-- ID --}}
                        <td>
                            <a
                                href="{{ route('admin.booking.show', $booking['booking_code']) }}"
                                class="booking-code booking-code-link"
                                title="UUID Booking: {{ $booking['booking_code'] }}">
                                {{ $booking['booking_short'] }}
                            </a>
                        </td>

                        {{-- USER (DISAMARKAN) --}}
                        <td>
                            <div class="booking-user">
                                <div class="booking-avatar">
                                    {{ $booking['user_initial'] }}
                                </div>

                                <div>
                                    <strong title="Kontak disamarkan untuk melindungi privasi pengunjung">
                                        {{ $booking['user_name'] }}
                                    </strong>

                                    <small>
                                        {{ $residencyLabel }}
                                    </small>
                                </div>
                            </div>
                        </td>

                        {{-- JENIS & JADWAL KUNJUNGAN --}}
                        <td>
                            <div class="booking-schedule">
                                <div class="booking-schedule-head">
                                    @if ($booking['type'] === 'regular')
                                    <span class="booking-badge regular">
                                        <span class="material-symbols-rounded">
                                            calendar_today
                                        </span>
                                        Reguler
                                    </span>
                                    @else
                                    <span class="booking-badge event">
                                        <span class="material-symbols-rounded">
                                            event
                                        </span>
                                        Event
                                    </span>
                                    @endif

                                    <strong title="{{ $booking['schedule_title'] }}">
                                        {{ $booking['schedule_title'] }}
                                    </strong>
                                </div>

                                <span>
                                    {{ $booking['schedule_detail'] }}
                                </span>
                            </div>
                        </td>

                        {{-- PAYMENT + NOMINAL --}}
                        <td>
                            <div class="booking-payment-cell">
                                @if ($booking['payment_status'] === 'free')
                                <span class="booking-status success">
                                    <span class="material-symbols-rounded">
                                        check_circle
                                    </span>
                                    Gratis
                                </span>
                                @elseif($booking['payment_status'] === 'paid')
                                <span class="booking-status success">
                                    <span class="material-symbols-rounded">
                                        check_circle
                                    </span>
                                    Sudah Bayar
                                </span>
                                @elseif($booking['payment_status'] === 'pending')
                                <span class="booking-status warning">
                                    <span class="material-symbols-rounded">
                                        schedule
                                    </span>
                                    Menunggu
                                </span>
                                @else
                                <span class="booking-status danger">
                                    <span class="material-symbols-rounded">
                                        error
                                    </span>
                                    Gagal
                                </span>
                                @endif

                                @if ($booking['payment_status'] !== 'free' && $booking['amount'] > 0)
                                <small class="booking-payment-amount">
                                    Rp {{ number_format($booking['amount'], 0, ',', '.') }}
                                </small>
                                @endif
                            </div>
                        </td>

                        {{-- QR --}}
                        <td>

                            @if ($booking['qr_status'] === 'active')
                            <span class="booking-status success">
                                <span class="material-symbols-rounded">
                                    qr_code_2
                                </span>
                                Aktif
                            </span>
                            @elseif($booking['qr_status'] === 'used')
                            <span class="booking-status info">
                                <span class="material-symbols-rounded">
                                    verified
                                </span>
                                Digunakan
                            </span>
                            @else
                            <span class="booking-status muted">
                                <span class="material-symbols-rounded">
                                    remove
                                </span>
                                Belum Ada
                            </span>
                            @endif

                        </td>

                        {{-- CREATED (WIB) --}}
                        <td>
                            <div class="booking-created">
                                {{ $booking['created_at_date'] }}

                                @if ($booking['created_at_time'] !== '')
                                <small>
                                    {{ $booking['created_at_time'] }}
                                </small>
                                @endif
                            </div>
                        </td>

                        {{-- ACTION --}}
                        <td class="booking-table-action">
                            <div class="booking-action-group">

                                <a href="{{ route('admin.booking.show', $booking['booking_code']) }}"
                                    class="booking-action-btn">

                                    <span class="material-symbols-rounded">
                                        visibility
                                    </span>

                                    Detail
                                </a>

                            </div>
                        </td>

                    </tr>

                    @empty

                    <tr>
                        <td colspan="8" class="booking-empty">
                            <span class="material-symbols-rounded">
                                search_off
                            </span>

                            <strong>
                                Data pemesanan tidak ditemukan
                            </strong>

                            <span>
                                Coba ubah kata kunci atau filter pencarian.
                            </span>
                        </td>
                    </tr>
                    @endforelse

                </tbody>

            </table>
        </div>

        {{-- PAGINATION --}}
        @if ($bookings->hasPages())

        @php
        $bookings->withQueryString();

        $firstPage = max(1, $bookings->currentPage() - 2);

        $lastPage = min(
        $bookings->lastPage(),
        $bookings->currentPage() + 2
        );
        @endphp

        <div class="booking-pagination">

            {{-- Informasi jumlah pemesanan --}}
            <div class="booking-pagination-info">
                Menampilkan

                <strong>
                    {{ $bookings->firstItem() }}–{{ $bookings->lastItem() }}
                </strong>

                dari

                <strong>{{ $bookings->total() }}</strong>

                pemesanan
            </div>

            {{-- Navigasi halaman --}}
            <nav class="booking-pagination-nav"
                aria-label="Navigasi halaman pemesanan">

                {{-- Previous --}}
                @if ($bookings->onFirstPage())

                <span class="booking-pagination-btn is-disabled"
                    aria-disabled="true">

                    <span class="material-symbols-rounded">
                        chevron_left
                    </span>

                </span>

                @else

                <a href="{{ $bookings->previousPageUrl() }}"
                    class="booking-pagination-btn"
                    aria-label="Halaman sebelumnya">

                    <span class="material-symbols-rounded">
                        chevron_left
                    </span>

                </a>

                @endif

                {{-- Nomor halaman --}}
                @for ($page = $firstPage; $page <= $lastPage; $page++)

                    @if ($page===$bookings->currentPage())

                    <span class="booking-pagination-btn is-active"
                        aria-current="page">
                        {{ $page }}
                    </span>

                    @else

                    <a href="{{ $bookings->url($page) }}"
                        class="booking-pagination-btn"
                        aria-label="Halaman {{ $page }}">
                        {{ $page }}
                    </a>

                    @endif

                    @endfor

                    {{-- Next --}}
                    @if ($bookings->hasMorePages())

                    <a href="{{ $bookings->nextPageUrl() }}"
                        class="booking-pagination-btn"
                        aria-label="Halaman berikutnya">

                        <span class="material-symbols-rounded">
                            chevron_right
                        </span>

                    </a>

                    @else

                    <span class="booking-pagination-btn is-disabled"
                        aria-disabled="true">

                        <span class="material-symbols-rounded">
                            chevron_right
                        </span>

                    </span>

                    @endif

            </nav>

        </div>

        @endif
    </div>

</div>

@endsection