@extends('layouts.admin')

@section('title', 'Laporan')
@section('page', 'Laporan')

@section('content')
    <div class="report-page">

        <div class="report-page-header">
            <div>
                <h1>Laporan</h1>
                <p>
                    Pantau dan rekap kunjungan warga serta operasional MAJA-TIX
                    berdasarkan periode yang dipilih.
                </p>
            </div>

            @php
                $exportUrl = fn(string $format) => \Illuminate\Support\Facades\Route::has('admin.report.export')
                    ? route('admin.report.export', ['format' => $format])
                    : '';
            @endphp

            <div class="report-export-actions">
                <button type="button" class="report-export-btn excel" data-report-export="excel"
                    data-export-url="{{ $exportUrl('excel') }}" title="Ekspor Excel sesuai filter saat ini">
                    <span class="material-symbols-rounded">table_view</span>
                    Ekspor Excel
                </button>

                <button type="button" class="report-export-btn pdf" data-report-export="pdf"
                    data-export-url="{{ $exportUrl('pdf') }}" title="Ekspor PDF sesuai filter saat ini">
                    <span class="material-symbols-rounded">picture_as_pdf</span>
                    Ekspor PDF
                </button>
            </div>
        </div>

        {{-- Kotak informasi sumber data (posisi di atas filter) --}}
        <div class="report-data-note" role="note">
            <span class="material-symbols-rounded" aria-hidden="true">info</span>
            <p>
                Laporan menampilkan data dari database MAJA-TIX dalam zona waktu <strong>WIB</strong>.
                Jumlah kedatangan <strong>Warga Kota Mojokerto</strong> dan <strong>Non-Warga Kota Mojokerto</strong>
                dihitung berdasarkan <strong>scan tiket gerbang yang berhasil</strong> (dilengkapi jumlah pengunjung
                berbeda).
                Registrasi dihitung dari tanggal pembuatan akun, sedangkan pembayaran dari tanggal transaksi dibuat.
                File Excel dan PDF mengikuti seluruh filter aktif.
            </p>
        </div>

        {{-- Filter Laporan --}}
        <div class="report-filter-card">
            <div class="report-filter-heading">
                <div class="report-filter-icon">
                    <span class="material-symbols-rounded">filter_alt</span>
                </div>
                <div>
                    <h3>Filter Laporan</h3>
                    <p>Tentukan periode, jenis laporan, dan kategori domisili warga.</p>
                </div>
            </div>

            @if (session('error'))
                <div class="report-filter-errors" role="alert">
                    <p>{{ session('error') }}</p>
                </div>
            @endif

            @if ($errors->any())
                <div class="report-filter-errors" role="alert">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('admin.report.index') }}" method="GET" class="report-filter-form">

                <div class="report-field">
                    <label for="tanggal_mulai">Tanggal Mulai</label>
                    <input type="date" id="tanggal_mulai" name="tanggal_mulai"
                        value="{{ old('tanggal_mulai', $tanggalMulai) }}" required>
                </div>

                <div class="report-field">
                    <label for="tanggal_akhir">Tanggal Akhir</label>
                    <input type="date" id="tanggal_akhir" name="tanggal_akhir"
                        value="{{ old('tanggal_akhir', $tanggalAkhir) }}" required>
                </div>

                <div class="report-field">
                    <label for="jenis">Jenis Laporan</label>
                    <select id="jenis" name="jenis">
                        <option value="semua" {{ $jenis === 'semua' ? 'selected' : '' }}>
                            Semua Laporan
                        </option>
                        <option value="registrasi" {{ $jenis === 'registrasi' ? 'selected' : '' }}>
                            Registrasi
                        </option>
                        <option value="tiket" {{ $jenis === 'tiket' ? 'selected' : '' }}>
                            Penggunaan Tiket
                        </option>
                        <option value="pembayaran" {{ $jenis === 'pembayaran' ? 'selected' : '' }}>
                            Pembayaran
                        </option>
                    </select>
                </div>

                <div class="report-field">
                    <label for="domisili">Domisili Warga</label>
                    <select id="domisili" name="domisili">
                        <option value="semua" {{ ($domisili ?? 'semua') === 'semua' ? 'selected' : '' }}>
                            Semua Warga (Kota &amp; Non-Kota)
                        </option>
                        <option value="warga_kota" {{ ($domisili ?? 'semua') === 'warga_kota' ? 'selected' : '' }}>
                            Warga Kota Mojokerto
                        </option>
                        <option value="non_warga" {{ ($domisili ?? 'semua') === 'non_warga' ? 'selected' : '' }}>
                            Non-Warga Kota Mojokerto
                        </option>
                    </select>
                </div>

                <div class="report-filter-buttons">
                    <button type="submit" class="report-apply-btn">
                        <span class="material-symbols-rounded">search</span>
                        Terapkan
                    </button>

                    <a href="{{ route('admin.report.index') }}" class="report-reset-btn">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Baris 1 Ringkasan: Kedatangan Warga Kota Mojokerto vs Non-Warga ke GOR --}}
        @php
            $kunjunganWarga = (int) ($ringkasan['kunjungan_warga_kota'] ?? 0);
            $kunjunganNonWarga = (int) ($ringkasan['kunjungan_non_warga'] ?? 0);
            $pengunjungWarga = (int) ($ringkasan['pengunjung_warga_kota'] ?? 0);
            $pengunjungNonWarga = (int) ($ringkasan['pengunjung_non_warga'] ?? 0);
            $persenWarga = (float) ($ringkasan['persen_warga_kota'] ?? 0);
            $persenNonWarga = (float) ($ringkasan['persen_non_warga'] ?? 0);
            $totalPendapatan = (float) ($ringkasan['total_pendapatan'] ?? 0);
        @endphp

        <div class="report-domisili-grid">
            <div class="report-summary-card report-domisili-card is-warga">
                <div class="report-domisili-head">
                    <div class="report-summary-top">
                        <span class="report-summary-icon green">
                            <span class="material-symbols-rounded">location_city</span>
                        </span>
                        <div>
                            <span class="report-summary-caption">Warga Kota Mojokerto</span>
                            <small class="report-domisili-sub">Datang ke GOR (scan gerbang berhasil)</small>
                        </div>
                    </div>
                    <span class="report-domisili-pct is-warga">
                        {{ number_format($persenWarga, 1, ',', '.') }}%
                    </span>
                </div>

                <div class="report-domisili-metric">
                    <strong>{{ number_format($kunjunganWarga, 0, ',', '.') }}</strong>
                    <span>kunjungan</span>
                </div>

                <p class="report-domisili-detail">
                    Dari <strong>{{ number_format($pengunjungWarga, 0, ',', '.') }}</strong> pengunjung berbeda
                </p>

                <div class="report-domisili-bar" aria-hidden="true">
                    <span class="is-warga" style="width: {{ min(100, max(0, $persenWarga)) }}%"></span>
                </div>
            </div>

            <div class="report-summary-card report-domisili-card is-non-warga">
                <div class="report-domisili-head">
                    <div class="report-summary-top">
                        <span class="report-summary-icon amber">
                            <span class="material-symbols-rounded">travel_explore</span>
                        </span>
                        <div>
                            <span class="report-summary-caption">Non-Warga Kota Mojokerto</span>
                            <small class="report-domisili-sub">Datang ke GOR (scan gerbang berhasil)</small>
                        </div>
                    </div>
                    <span class="report-domisili-pct is-non-warga">
                        {{ number_format($persenNonWarga, 1, ',', '.') }}%
                    </span>
                </div>

                <div class="report-domisili-metric">
                    <strong>{{ number_format($kunjunganNonWarga, 0, ',', '.') }}</strong>
                    <span>kunjungan</span>
                </div>

                <p class="report-domisili-detail">
                    Dari <strong>{{ number_format($pengunjungNonWarga, 0, ',', '.') }}</strong> pengunjung berbeda
                </p>

                <div class="report-domisili-bar" aria-hidden="true">
                    <span class="is-non-warga" style="width: {{ min(100, max(0, $persenNonWarga)) }}%"></span>
                </div>
            </div>
        </div>

        {{-- Baris 2 Ringkasan: Operasional & Total Pendapatan Retribusi --}}
        <div class="report-summary-grid">
            <div class="report-summary-card">
                <div class="report-summary-top">
                    <span class="report-summary-icon red">
                        <span class="material-symbols-rounded">app_registration</span>
                    </span>
                    <span class="report-summary-caption">Registrasi berhasil</span>
                </div>
                <strong>{{ number_format((int) $ringkasan['registrasi'], 0, ',', '.') }}</strong>
                <p>Akun terdaftar sesuai filter saat ini</p>
            </div>

            <div class="report-summary-card">
                <div class="report-summary-top">
                    <span class="report-summary-icon green">
                        <span class="material-symbols-rounded">confirmation_number</span>
                    </span>
                    <span class="report-summary-caption">Total tiket digunakan</span>
                </div>
                <strong>{{ number_format((int) $ringkasan['tiket_digunakan'], 0, ',', '.') }}</strong>
                <p>Total kunjungan hadir di gerbang GOR</p>
            </div>

            <div class="report-summary-card">
                <div class="report-summary-top">
                    <span class="report-summary-icon gold">
                        <span class="material-symbols-rounded">payments</span>
                    </span>
                    <span class="report-summary-caption">Pendapatan retribusi</span>
                </div>
                <strong class="report-summary-money">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</strong>
                <p>{{ number_format((int) $ringkasan['pembayaran'], 0, ',', '.') }} pembayaran berhasil</p>
            </div>
        </div>

        {{-- Tabel Rincian Laporan (9 Kolom Rapi) --}}
        <div class="report-table-card">
            <div class="report-table-header">
                <div>
                    <h3>Rincian Laporan</h3>
                    <p>
                        Periode
                        {{ \Carbon\Carbon::parse($tanggalMulai)->locale('id')->translatedFormat('d M Y') }}
                        &ndash;
                        {{ \Carbon\Carbon::parse($tanggalAkhir)->locale('id')->translatedFormat('d M Y') }}
                    </p>
                </div>

                <span class="report-result-count">
                    {{ number_format($laporan->total(), 0, ',', '.') }} data
                </span>
            </div>

            <div class="report-table-responsive">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Tanggal (WIB)</th>
                            <th>Kode</th>
                            <th>Jenis Laporan</th>
                            <th>Domisili Warga</th>
                            <th>Kategori Tiket</th>
                            <th>Metode Pembayaran</th>
                            <th>Nominal</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($laporan as $item)
                            <tr>
                                <td class="report-cell-num">
                                    {{ $laporan->firstItem() + $loop->index }}
                                </td>

                                <td>
                                    <div class="report-datetime">
                                        <span>{{ $item['tanggal_date'] }}</span>
                                        @if (!empty($item['tanggal_time']))
                                            <small>{{ $item['tanggal_time'] }}</small>
                                        @endif
                                    </div>
                                </td>

                                <td>
                                    @if ($item['jenis'] !== 'registrasi' && !empty($item['kode']) && \Illuminate\Support\Str::isUuid((string) $item['kode']))
                                        <a href="{{ route('admin.booking.show', ['booking' => $item['kode']]) }}"
                                            class="report-code report-code-link" title="UUID: {{ $item['kode'] }}">
                                            {{ $item['kode_short'] }}
                                        </a>
                                    @else
                                        <span class="report-code" title="UUID: {{ $item['kode'] }}">
                                            {{ $item['kode_short'] }}
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    @if ($item['jenis'] === 'registrasi')
                                        Registrasi
                                    @elseif ($item['jenis'] === 'tiket')
                                        Penggunaan Tiket
                                    @else
                                        Pembayaran
                                    @endif
                                </td>

                                <td>
                                    @if (($item['domisili_key'] ?? '') === 'warga_kota')
                                        <span class="report-domisili is-warga">
                                            Warga Kota Mojokerto
                                        </span>
                                    @elseif (($item['domisili_key'] ?? '') === 'non_warga')
                                        <span class="report-domisili is-non-warga">
                                            Non-Warga Kota Mojokerto
                                        </span>
                                    @else
                                        <span class="report-domisili is-unverified">
                                            Belum Terverifikasi
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    @if (($item['kategori_tiket_type'] ?? null) === 'regular')
                                        <span class="report-ticket-pill is-regular">
                                            {{ $item['kategori_tiket'] }}
                                        </span>
                                    @elseif (($item['kategori_tiket_type'] ?? null) === 'event')
                                        <span class="report-ticket-pill is-event" title="{{ $item['kategori_tiket'] }}">
                                            {{ $item['kategori_tiket'] }}
                                        </span>
                                    @else
                                        <span class="report-muted">-</span>
                                    @endif
                                </td>

                                <td>{{ $item['metode_pembayaran'] }}</td>

                                <td class="report-cell-amount">
                                    @if ($item['nominal'] !== null)
                                        Rp {{ number_format((float) $item['nominal'], 0, ',', '.') }}
                                    @else
                                        <span class="report-muted">-</span>
                                    @endif
                                </td>

                                <td>
                                    <span class="report-status {{ $item['status_tone'] ?? 'neutral' }}">
                                        {{ $item['status_label'] ?? '-' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr class="report-empty-row">
                                <td colspan="9" class="report-empty-cell">
                                    <div class="report-empty-state">
                                        <div class="report-empty-icon" aria-hidden="true">
                                            <span class="material-symbols-rounded">search_off</span>
                                        </div>
                                        <h3>Data laporan tidak ditemukan</h3>
                                        <p>Coba ubah periode tanggal, jenis laporan, atau filter domisili warga.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Web --}}
            @if ($laporan->hasPages())
                @php
                    $firstPage = max(1, $laporan->currentPage() - 2);
                    $lastPage = min($laporan->lastPage(), $laporan->currentPage() + 2);
                @endphp

                <div class="report-pagination">
                    <div class="report-pagination-info">
                        Menampilkan
                        <strong>{{ $laporan->firstItem() }}&ndash;{{ $laporan->lastItem() }}</strong>
                        dari <strong>{{ number_format($laporan->total(), 0, ',', '.') }}</strong> data
                    </div>

                    <nav class="report-pagination-nav" aria-label="Navigasi halaman laporan">
                        @if ($laporan->onFirstPage())
                            <span class="report-pagination-btn is-disabled" aria-disabled="true">
                                <span class="material-symbols-rounded">chevron_left</span>
                            </span>
                        @else
                            <a href="{{ $laporan->previousPageUrl() }}" class="report-pagination-btn"
                                aria-label="Halaman sebelumnya">
                                <span class="material-symbols-rounded">chevron_left</span>
                            </a>
                        @endif

                        @for ($page = $firstPage; $page <= $lastPage; $page++)
                            @if ($page === $laporan->currentPage())
                                <span class="report-pagination-btn is-active" aria-current="page">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $laporan->url($page) }}" class="report-pagination-btn"
                                    aria-label="Halaman {{ $page }}">
                                    {{ $page }}
                                </a>
                            @endif
                        @endfor

                        @if ($laporan->hasMorePages())
                            <a href="{{ $laporan->nextPageUrl() }}" class="report-pagination-btn"
                                aria-label="Halaman berikutnya">
                                <span class="material-symbols-rounded">chevron_right</span>
                            </a>
                        @else
                            <span class="report-pagination-btn is-disabled" aria-disabled="true">
                                <span class="material-symbols-rounded">chevron_right</span>
                            </span>
                        @endif
                    </nav>
                </div>
            @endif
        </div>
    </div>
@endsection
