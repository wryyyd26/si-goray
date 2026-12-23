@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page', 'Dashboard')

@section('content')
    {{-- SIGORAY_DASHBOARD_BINDINGS_V1 --}}
    <script>
        window.SIGORAY_DASHBOARD = @json([
            'booking' => $bookingChart,
            'payment' => $paymentCounts,
        ]);
    </script>

    @php
        $nowWib = now()->timezone('Asia/Jakarta')->locale('id');
        $hour = $nowWib->hour;
        $greeting = match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat pagi',
            $hour >= 11 && $hour < 15 => 'Selamat siang',
            $hour >= 15 && $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    @endphp

    <section class="dashboard-hero" aria-label="Ringkasan header dashboard">
        <div class="dashboard-hero-content">
            <div class="dashboard-hero-kicker">
                <span class="material-symbols-rounded" aria-hidden="true">waving_hand</span>
                <span>ADMINISTRATOR AREA</span>
            </div>

            <h1>{{ $greeting }}, Admin</h1>

            <p class="dashboard-hero-date">
                {{ $nowWib->translatedFormat('l, d F Y') }}
            </p>
        </div>

        <div class="dashboard-hero-venue">
            <div class="dashboard-hero-venue-icon" aria-hidden="true">
                <span class="material-symbols-rounded">apartment</span>
            </div>
            <div class="dashboard-hero-venue-info">
                <strong>GOR Maja-Tix</strong>
                <span>Kota Mojokerto</span>
            </div>
        </div>
    </section>

    @php
        $regularRemaining = max(0, $regularCapacity - $regularUsed);
        $regularPercent = $regularCapacity > 0 ? min(100, (int) round(($regularUsed / $regularCapacity) * 100)) : 0;
        $regularBarState =
            $regularCapacity === 0
                ? 'is-empty'
                : ($regularPercent >= 90
                    ? 'is-danger'
                    : ($regularPercent >= 70
                        ? 'is-warning'
                        : 'is-ok'));
    @endphp

    <div class="stats-grid">
        {{-- Total Pengguna --}}
        <a href="{{ route('admin.user.index') }}" class="stat-card">
            <div class="stat-header">
                <span class="stat-label">Total Pengguna</span>
                <span class="stat-icon-box is-blue" aria-hidden="true">
                    <span class="material-symbols-rounded">group</span>
                </span>
            </div>
            <div class="stat-content">
                <h2>{{ number_format($totalUsers, 0, ',', '.') }}</h2>
                @if ($newUsersThisMonth > 0)
                    <div class="stat-trend positive">
                        <span class="material-symbols-rounded" aria-hidden="true">trending_up</span>
                        <span>+{{ number_format($newUsersThisMonth, 0, ',', '.') }} pengguna bulan ini</span>
                    </div>
                @else
                    <div class="stat-trend neutral">
                        <span>Belum ada pengguna baru bulan ini</span>
                    </div>
                @endif
            </div>
        </a>

        {{-- Booking Reguler --}}
        <a href="{{ route('admin.reguler.index') }}" class="stat-card">
            <div class="stat-header">
                <span class="stat-label">Booking Reguler &middot; Hari Ini</span>
                <span class="stat-icon-box is-red" aria-hidden="true">
                    <span class="material-symbols-rounded">calendar_today</span>
                </span>
            </div>
            <div class="stat-content">
                <h2>
                    {{ number_format($regularUsed, 0, ',', '.') }}
                    <span class="stat-capacity">/ {{ number_format($regularCapacity, 0, ',', '.') }}</span>
                </h2>
                <div class="stat-progress" role="progressbar" aria-valuenow="{{ $regularPercent }}" aria-valuemin="0"
                    aria-valuemax="100" aria-label="Okupansi kuota reguler hari ini">
                    <div class="stat-progress-fill {{ $regularBarState }}" style="width: {{ $regularPercent }}%"></div>
                </div>
                <div class="stat-trend neutral stat-trend-split">
                    @if ($regularCapacity > 0)
                        <span>Sisa: {{ number_format($regularRemaining, 0, ',', '.') }} tempat</span>
                        <strong>{{ $regularPercent }}%</strong>
                    @else
                        <span>Belum ada slot aktif hari ini</span>
                    @endif
                </div>
            </div>
        </a>

        {{-- Booking Event --}}
        <a href="{{ route('admin.events.index') }}" class="stat-card">
            <div class="stat-header">
                <span class="stat-label">Booking Tiket Event</span>
                <span class="stat-icon-box is-amber" aria-hidden="true">
                    <span class="material-symbols-rounded">event_available</span>
                </span>
            </div>
            <div class="stat-content">
                <h2>{{ number_format($eventUsed, 0, ',', '.') }}</h2>
                <div class="stat-trend neutral">
                    <span>Total kuota event terpakai</span>
                </div>
            </div>
        </a>

        {{-- Pendapatan --}}
        <a href="{{ route('admin.payment.pembayaran') }}" class="stat-card">
            <div class="stat-header">
                <span class="stat-label">Pendapatan Bulan Ini</span>
                <span class="stat-icon-box is-green" aria-hidden="true">
                    <span class="material-symbols-rounded">payments</span>
                </span>
            </div>
            <div class="stat-content">
                <h2 class="stat-value-currency">Rp {{ number_format($revenueThisMonth, 0, ',', '.') }}</h2>
                <div class="stat-trend neutral">
                    <span>Pembayaran sukses bulan ini</span>
                </div>
            </div>
        </a>
    </div>

    {{-- =========================
        CHARTS SECTION
    ========================= --}}
    @php
        $totalPayments =
            (int) ($paymentCounts['success'] ?? 0) +
            (int) ($paymentCounts['pending'] ?? 0) +
            (int) ($paymentCounts['failed'] ?? 0);
        $pctSuccess = $totalPayments > 0 ? round(($paymentCounts['success'] / $totalPayments) * 100) : 0;
        $pctPending = $totalPayments > 0 ? round(($paymentCounts['pending'] / $totalPayments) * 100) : 0;
        $pctFailed = $totalPayments > 0 ? round(($paymentCounts['failed'] / $totalPayments) * 100) : 0;
    @endphp

    <div class="charts-grid">
        {{-- Bar Chart --}}
        <div class="dashboard-card line-chart-card">
            <div class="card-header">
                <div class="card-title-group">
                    <span class="material-symbols-rounded" aria-hidden="true">bar_chart</span>
                    <h3>Grafik Pemesanan {{ $bookingChart['year'] }}</h3>
                </div>
                <div class="chart-legend-custom" role="group" aria-label="Filter seri grafik pemesanan">
                    <button type="button" class="legend-item" data-dataset-index="0" aria-pressed="true">
                        <span class="dot reguler"></span>
                        <span>Reguler</span>
                    </button>
                    <button type="button" class="legend-item" data-dataset-index="1" aria-pressed="true">
                        <span class="dot event"></span>
                        <span>Event</span>
                    </button>
                </div>
            </div>
            <div class="chart-container">
                <canvas id="bookingChart"></canvas>
            </div>
        </div>

        {{-- Donut Chart --}}
        <div class="dashboard-card donut-chart-card">
            <div class="card-header">
                <div class="card-title-group">
                    <span class="material-symbols-rounded" aria-hidden="true">donut_large</span>
                    <h3>Status Pembayaran</h3>
                </div>
            </div>
            <div class="chart-container donut-container">
                <canvas id="paymentChart"></canvas>
                <div class="donut-center" aria-hidden="true">
                    <strong>{{ number_format($totalPayments, 0, ',', '.') }}</strong>
                    <span>{{ $totalPayments > 0 ? 'Total Transaksi' : 'Belum ada data' }}</span>
                </div>
            </div>
            <div class="donut-legend">
                <div class="legend-row">
                    <div class="legend-label"><span class="dot success"></span> Selesai</div>
                    <div class="legend-value-group">
                        <span
                            class="legend-value success-text">{{ number_format($paymentCounts['success'], 0, ',', '.') }}</span>
                        <span class="legend-percent">{{ $pctSuccess }}%</span>
                    </div>
                </div>
                <div class="legend-row">
                    <div class="legend-label"><span class="dot warning"></span> Menunggu</div>
                    <div class="legend-value-group">
                        <span
                            class="legend-value warning-text">{{ number_format($paymentCounts['pending'], 0, ',', '.') }}</span>
                        <span class="legend-percent">{{ $pctPending }}%</span>
                    </div>
                </div>
                <div class="legend-row">
                    <div class="legend-label"><span class="dot danger"></span> Gagal / Batal</div>
                    <div class="legend-value-group">
                        <span
                            class="legend-value danger-text">{{ number_format($paymentCounts['failed'], 0, ',', '.') }}</span>
                        <span class="legend-percent">{{ $pctFailed }}%</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- =========================
        TRANSACTION TABLE
    ========================= --}}
    <div class="dashboard-card table-card">
        <div class="card-header">
            <div class="card-title-group">
                <span class="material-symbols-rounded" aria-hidden="true">receipt_long</span>
                <h3>Transaksi Terbaru</h3>
            </div>
            <a href="{{ route('admin.payment.pembayaran') }}" class="btn-outline">
                <span>Semua Transaksi</span>
                <span class="material-symbols-rounded" aria-hidden="true">arrow_forward</span>
            </a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>KODE BAYAR</th>
                        <th>PENGGUNA</th>
                        <th>TIKET</th>
                        <th>KUNJUNGAN</th>
                        <th class="col-amount">TOTAL</th>
                        <th>STATUS</th>
                        <th>WAKTU</th>
                        <th class="col-action"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($latestTransactions as $tx)
                        @php
                            $isEvent = strtoupper((string) $tx->jenis_booking) === 'EVENT';
                            $paymentStatus = strtoupper((string) $tx->status_pembayaran);
                            $isSuccess = $paymentStatus === 'SUCCESS';
                            $isPending = $paymentStatus === 'PENDING';
                            $detailUrl = route('admin.payment.show', $tx->id);
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ $detailUrl }}" class="tx-code-link">{{ $tx->kode_bayar }}</a>
                            </td>
                            <td>{{ $tx->user_label }}</td>
                            <td>
                                <span class="ticket-pill {{ $isEvent ? 'is-event' : 'is-reguler' }}">
                                    {{ $isEvent ? 'Event' : 'Reguler' }}
                                </span>
                            </td>
                            <td class="col-tabular">
                                {{ $tx->tanggal_kunjungan ? \Carbon\Carbon::parse($tx->tanggal_kunjungan)->format('d/m/Y') : '-' }}
                            </td>
                            <td class="col-amount">Rp {{ number_format((float) $tx->nominal, 0, ',', '.') }}</td>
                            <td>
                                <span
                                    class="badge {{ $isSuccess ? 'badge-success' : ($isPending ? 'badge-warning' : 'badge-danger') }}">
                                    {{ $isSuccess ? 'Selesai' : ($isPending ? 'Menunggu' : 'Gagal / Batal') }}
                                </span>
                            </td>
                            <td class="col-time">
                                {{ $tx->created_at ? \Carbon\Carbon::parse($tx->created_at)->format('d/m/Y H:i') : '-' }}
                            </td>
                            <td class="col-action">
                                <a href="{{ $detailUrl }}" class="table-row-link" title="Lihat detail pembayaran"
                                    aria-label="Lihat detail transaksi {{ $tx->kode_bayar }}">
                                    <span class="material-symbols-rounded" aria-hidden="true">chevron_right</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="table-empty-state">
                                    <span class="material-symbols-rounded" aria-hidden="true">receipt_long</span>
                                    <p>Belum ada transaksi pembayaran.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
