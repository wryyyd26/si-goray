<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Laporan Operasional &amp; Kunjungan MAJA-TIX</title>
    <style>
        @page {
            margin: 20px 22px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5px;
            color: #1f2937;
            margin: 0;
        }

        .report-header {
            border-bottom: 2px solid #d71920;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }

        .report-header h1 {
            font-size: 14px;
            margin: 0 0 3px;
            color: #111827;
            letter-spacing: 0.2px;
        }

        .report-header .subtitle {
            font-size: 9px;
            color: #4b5563;
            margin: 0;
        }

        .meta-bar {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            background: #f8fafc;
            border: 1px solid #d1d5db;
        }

        .meta-bar td {
            padding: 5px 8px;
            font-size: 8px;
            color: #374151;
            border: none;
        }

        .meta-bar strong {
            color: #111827;
        }

        .summary-title {
            font-size: 9px;
            font-weight: bold;
            color: #111827;
            margin: 0 0 5px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .summary-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 12px;
        }

        .summary-cell {
            width: 20%;
            border: 1px solid #d1d5db;
            background: #ffffff;
            padding: 7px 8px;
            vertical-align: top;
        }

        .summary-cell.warga {
            border-top: 3px solid #15803d;
            background: #f0fdf4;
        }

        .summary-cell.non-warga {
            border-top: 3px solid #b45309;
            background: #fffbeb;
        }

        .summary-cell.neutral {
            border-top: 3px solid #475569;
        }

        .summary-cell.revenue {
            border-top: 3px solid #d71920;
            background: #fef2f2;
        }

        .summary-label {
            font-size: 7.5px;
            color: #4b5563;
            margin-bottom: 3px;
            display: block;
        }

        .summary-value {
            font-size: 11px;
            font-weight: bold;
            color: #111827;
            display: block;
            margin-bottom: 2px;
        }

        .summary-note {
            font-size: 7px;
            color: #6b7280;
            display: block;
            line-height: 1.35;
        }

        table.data-table {
            border-collapse: collapse;
            width: 100%;
            table-layout: fixed;
        }

        table.data-table th,
        table.data-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            overflow-wrap: anywhere;
            word-wrap: break-word;
            vertical-align: top;
        }

        table.data-table th {
            background: #1e293b;
            color: #ffffff;
            font-size: 7.8px;
            text-align: left;
            font-weight: bold;
        }

        table.data-table td {
            font-size: 7.8px;
        }

        table.data-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        table.data-table tr {
            page-break-inside: avoid;
        }

        .col-no {
            width: 4%;
            text-align: center;
        }

        .col-date {
            width: 12%;
        }

        .col-code {
            width: 17%;
            font-family: DejaVu Sans Mono, monospace;
            font-size: 7px;
        }

        .col-jenis {
            width: 10%;
        }

        .col-domisili {
            width: 14%;
        }

        .col-tiket {
            width: 14%;
        }

        .col-metode {
            width: 10%;
        }

        .col-nominal {
            width: 8%;
            text-align: right;
            font-weight: bold;
        }

        .col-status {
            width: 11%;
        }

        .footer {
            margin-top: 10px;
            padding-top: 6px;
            border-top: 1px solid #e5e7eb;
            font-size: 7.5px;
            color: #6b7280;
        }
    </style>
</head>

<body>
    @php
        $kunjunganWarga = (int) ($ringkasan['kunjungan_warga_kota'] ?? 0);
        $kunjunganNonWarga = (int) ($ringkasan['kunjungan_non_warga'] ?? 0);
        $pengunjungWarga = (int) ($ringkasan['pengunjung_warga_kota'] ?? 0);
        $pengunjungNonWarga = (int) ($ringkasan['pengunjung_non_warga'] ?? 0);
        $persenWarga = (float) ($ringkasan['persen_warga_kota'] ?? 0);
        $persenNonWarga = (float) ($ringkasan['persen_non_warga'] ?? 0);
        $totalTiket = (int) ($ringkasan['tiket_digunakan'] ?? 0);
        $totalRegistrasi = (int) ($ringkasan['registrasi'] ?? 0);
        $totalPembayaran = (int) ($ringkasan['pembayaran'] ?? 0);
        $totalPendapatan = (float) ($ringkasan['total_pendapatan'] ?? 0);

        $colClasses = [
            'col-no',
            'col-date',
            'col-code',
            'col-jenis',
            'col-domisili',
            'col-tiket',
            'col-metode',
            'col-nominal',
            'col-status',
        ];
    @endphp

    <div class="report-header">
        <h1>LAPORAN OPERASIONAL &amp; KUNJUNGAN GOR SENI MAJAPAHIT</h1>
        <p class="subtitle">Sistem Reservasi &amp; Tiket Digital MAJA-TIX &mdash; Pemerintah Kota Mojokerto</p>
    </div>

    <table class="meta-bar">
        <tr>
            <td><strong>Periode:</strong> {{ $periodeLabel ?? $tanggalMulai . ' s.d. ' . $tanggalAkhir }}</td>
            <td><strong>Jenis Laporan:</strong> {{ $jenisLabel ?? ucfirst($jenis) }}</td>
            <td><strong>Domisili:</strong> {{ $domisiliLabel ?? 'Semua Warga' }}</td>
            <td style="text-align: right;"><strong>Total Data:</strong> {{ number_format($rows->count(), 0, ',', '.') }}
                baris</td>
        </tr>
    </table>

    <div class="summary-title">Ringkasan Rekapitulasi</div>
    <table class="summary-table">
        <tr>
            <td class="summary-cell warga">
                <span class="summary-label">Warga Kota Mojokerto</span>
                <span class="summary-value">{{ number_format($kunjunganWarga, 0, ',', '.') }} kunjungan</span>
                <span class="summary-note">
                    dari {{ number_format($pengunjungWarga, 0, ',', '.') }} pengunjung berbeda &middot;
                    {{ number_format($persenWarga, 1, ',', '.') }}%
                </span>
            </td>
            <td class="summary-cell non-warga">
                <span class="summary-label">Non-Warga Kota Mojokerto</span>
                <span class="summary-value">{{ number_format($kunjunganNonWarga, 0, ',', '.') }} kunjungan</span>
                <span class="summary-note">
                    dari {{ number_format($pengunjungNonWarga, 0, ',', '.') }} pengunjung berbeda &middot;
                    {{ number_format($persenNonWarga, 1, ',', '.') }}%
                </span>
            </td>
            <td class="summary-cell neutral">
                <span class="summary-label">Total Tiket Digunakan</span>
                <span class="summary-value">{{ number_format($totalTiket, 0, ',', '.') }}</span>
                <span class="summary-note">Scan gerbang berhasil</span>
            </td>
            <td class="summary-cell neutral">
                <span class="summary-label">Registrasi Akun</span>
                <span class="summary-value">{{ number_format($totalRegistrasi, 0, ',', '.') }}</span>
                <span class="summary-note">Akun terdaftar periode ini</span>
            </td>
            <td class="summary-cell revenue">
                <span class="summary-label">Pendapatan Retribusi</span>
                <span class="summary-value">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</span>
                <span class="summary-note">{{ number_format($totalPembayaran, 0, ',', '.') }} pembayaran
                    berhasil</span>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                @foreach ($headings as $idx => $heading)
                    <th class="{{ $colClasses[$idx] ?? '' }}">{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    @foreach ($row as $idx => $cell)
                        <td class="{{ $colClasses[$idx] ?? '' }}">{{ $cell }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Dicetak pada {{ $generatedAt->translatedFormat('d F Y, H:i') }} WIB dari sistem MAJA-TIX.
        Data NIK dan kontak pengunjung tidak ditampilkan dalam laporan demi menjaga keamanan privasi data.
    </div>
</body>

</html>
