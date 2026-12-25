@extends('layouts.app')

@section('title', 'Detail Event | MAJA-TIX')

@section('content')
@include('components.navbar')

@php
    // Tetap menggunakan data yang sudah dikirim controller SI-GORAY.
    $event = $eventData ?? $event ?? [];
    $title = $event['title'] ?? 'Detail Event';
    $description = $event['description'] ?? 'Belum ada deskripsi event.';
    $image = $event['image'] ?? $event['image_url'] ?? '';
    $category = $event['category'] ?? 'Event';
    $remaining = max(0, (int) ($event['remaining'] ?? 0));
    $total = max(0, (int) ($event['total'] ?? 0));
    $price = $event['price'] ?? 'Gratis';
    $priceAmount = isset($event['price_amount']) ? (float) $event['price_amount'] : null;
    $wargaPrice = $event['warga_price'] ?? 'Gratis';
    $wargaPriceAmount = (float) ($event['warga_price_amount'] ?? 0);
    $wargaDiscountPercent = (int) ($event['warga_discount_percent'] ?? 0);
    $isWargaFree = array_key_exists('is_warga_free', $event)
        ? (bool) $event['is_warga_free']
        : ($wargaPriceAmount <= 0);
    $eventId = $event['id'] ?? null;

    $schedules = $event['schedules'] ?? [];
    $schedule = $schedules[0] ?? []; // Ringkasan; pilihan jadwal tetap di halaman pemesanan.
    $jumlahJadwal = count($schedules);
    $date = $schedule['date'] ?? null;
    $startTime = $schedule['start_time'] ?? null;
    $endTime = $schedule['end_time'] ?? null;

    if ($image && preg_match('~^http://(?:localhost|127\.0\.0\.1):8000/~', $image)) {
        // Poster yang tersimpan dengan alamat localhost pengembang agar dapat dibuka melalui IP LAN.
        $image = preg_replace(
            '~^http://(?:localhost|127\.0\.0\.1):8000/~',
            rtrim(url('/'), '/') . '/',
            $image
        );
    } elseif ($image && !str_starts_with($image, 'http://') && !str_starts_with($image, 'https://')) {
        $image = asset($image);
    }

    $posterFallback = asset('images/events/futsal.jpg');
    $dateLabel = $date
        ? \Illuminate\Support\Carbon::parse($date)->locale('id')->translatedFormat('l, d F Y')
        : 'Jadwal belum tersedia';

    $timeLabel = $startTime
        ? substr($startTime, 0, 5) . ' WIB'
        : 'Waktu belum tersedia';

    if ($startTime && $endTime) {
        $timeLabel = substr($startTime, 0, 5) . '–' . substr($endTime, 0, 5) . ' WIB';
    }

    $used = max(0, $total - $remaining);
    $progress = $total > 0 ? min(100, ($used / $total) * 100) : 0;
@endphp

{{-- CSS khusus halaman ini agar tidak mengubah komponen event lain milik tim frontend. --}}
<link rel="stylesheet" href="{{ asset('css/event-detail-majatix.css') }}?v=2">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<main class="event-detail-page event-detail-page--majatix">
    <div class="event-detail-container">
        <header class="event-detail-hero">
            <a href="{{ route('home') }}" class="event-detail-back">
                <span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>
                Kembali ke Beranda
            </a>
            <span class="event-detail-kicker">MAJA-TIX <span aria-hidden="true">•</span> DETAIL EVENT</span>
            <h1>Jelajahi <span>Detail Event</span></h1>
            <p>Temukan informasi kegiatan, jadwal, harga, dan ketersediaan tiket sebelum memesan.</p>
        </header>

        <section class="event-detail" aria-label="Detail kegiatan dan pemesanan tiket">
            {{-- Kolom kiri: poster dan deskripsi tepat di bawahnya. --}}
            <div class="event-detail-left">
                <figure class="event-main-image">
                    <img
                        src="{{ $image ?: $posterFallback }}"
                        alt="Poster {{ $title }}"
                        loading="eager"
                        decoding="async"
                        onerror="this.onerror=null;this.src='{{ $posterFallback }}';"
                    >
                    <figcaption>
                        <span class="material-symbols-rounded" aria-hidden="true">image</span>
                        Poster kegiatan
                    </figcaption>
                </figure>

                <section class="event-description" aria-labelledby="event-description-heading">
                    <div class="event-description-title">
                        <span class="material-symbols-rounded" aria-hidden="true">description</span>
                        <h2 id="event-description-heading">Deskripsi Event</h2>
                    </div>
                    <p>{{ $description }}</p>
                </section>
            </div>

            <aside class="event-ticket-panel" aria-label="Informasi tiket {{ $title }}">
                <div class="ticket-summary">
                    <div class="event-summary-top">
                        <span class="events-eyebrow">{{ $category }}</span>
                        <span class="event-stock-status {{ $remaining > 0 ? 'is-available' : 'is-unavailable' }}">
                            {{ $remaining > 0 ? 'Tiket tersedia' : 'Tiket habis' }}
                        </span>
                    </div>

                    <h2>{{ $title }}</h2>
                    <p class="event-summary-description">
                        {{ \Illuminate\Support\Str::limit(strip_tags((string) $description), 160) }}
                    </p>

                    <ul class="event-meta">
                        <li>
                            <span class="material-symbols-rounded" aria-hidden="true">calendar_month</span>
                            <div>
                                <span class="event-meta-label">Tanggal kegiatan</span>
                                <strong>{{ $dateLabel }}</strong>
                                @if ($jumlahJadwal > 1)
                                    <small>Ringkasan jadwal pertama • {{ $jumlahJadwal }} jadwal tersedia</small>
                                @endif
                            </div>
                        </li>
                        <li>
                            <span class="material-symbols-rounded" aria-hidden="true">schedule</span>
                            <div>
                                <span class="event-meta-label">Waktu kegiatan</span>
                                <strong>{{ $timeLabel }}</strong>
                            </div>
                        </li>
                        <li>
                            <span class="material-symbols-rounded" aria-hidden="true">location_on</span>
                            <div>
                                <span class="event-meta-label">Lokasi</span>
                                <strong>GOR A. Yani, Kota Mojokerto</strong>
                            </div>
                        </li>
                    </ul>

                    <div class="event-quota-box">
                        <div class="event-quota-heading">
                            <div>
                                <span class="event-quota-label">Ketersediaan tiket</span>
                                <strong>{{ $remaining }} <small>dari {{ $total }} tiket</small></strong>
                            </div>
                            <span class="material-symbols-rounded" aria-hidden="true">confirmation_number</span>
                        </div>
                        <div
                            class="ticket-quota"
                            role="progressbar"
                            aria-label="Persentase kuota tiket terpakai"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-valuenow="{{ (int) round($progress) }}"
                        ><span style="width: {{ $progress }}%"></span></div>
                        <small class="event-quota-note">Indikator menampilkan kuota yang telah terpakai.</small>
                    </div>

                    <div class="event-price-heading">
                        <h3>Kategori Harga Tiket</h3>
                        <p>Tarif disesuaikan dengan domisili berdasarkan NIK.</p>
                    </div>
                    <div class="event-price-options">
                        <div class="ticket-price-option">
                            <div class="event-price-copy">
                                <strong>Warga Kota Mojokerto</strong>
                                <span>
                                    @if ($isWargaFree)
                                        NIK Kota Mojokerto &bull; Gratis
                                    @elseif ($wargaDiscountPercent > 0)
                                        NIK Kota Mojokerto &bull; Potongan {{ $wargaDiscountPercent }}%
                                    @else
                                        NIK Kota Mojokerto &bull; Tarif khusus warga
                                    @endif
                                </span>
                            </div>
                            @if ($isWargaFree)
                                <span class="event-price-badge event-price-badge--free">Gratis</span>
                            @else
                                <div class="event-price-stack">
                                    <div class="event-price-badge-group">
                                        @if ($wargaDiscountPercent > 0)
                                            <span class="event-price-discount-pill">-{{ $wargaDiscountPercent }}%</span>
                                        @endif
                                        <span class="event-price-badge event-price-badge--discount">{{ $wargaPrice }}</span>
                                    </div>
                                    @if ($wargaDiscountPercent > 0 && $priceAmount !== null && $priceAmount > $wargaPriceAmount)
                                        <span class="event-price-strike">{{ $price }}</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                        <div class="ticket-price-option">
                            <div class="event-price-copy">
                                <strong>Luar Kota Mojokerto</strong>
                                <span>NIK luar Kota Mojokerto &bull; Tarif normal</span>
                            </div>
                            <span class="event-price-badge event-price-badge--paid">{{ $price }}</span>
                        </div>
                    </div>
                </div>

                <div class="ticket-bottom">
                    <div class="event-booking-brand">
                        <img src="{{ asset('images/Logo-Maja-tix.png') }}"
                             alt="Logo MAJA-TIX" class="ticket-brand-logo" loading="lazy">
                        <div>
                            <strong>PESAN TIKET EVENT</strong>
                            <p>Pilih kategori yang sesuai dengan NIK kamu.</p>
                        </div>
                    </div>

                    @if ($remaining > 0 && filled($eventId))
                        <a
                            href="{{ route('events.pesan-tiket', ['event' => $eventId]) }}"
                            class="ticket-category-button ticket-category-button--primary"
                            id="ticket-warga"
                        >
                            <span class="material-symbols-rounded" aria-hidden="true">person</span>
                            Warga Kota Mojokerto
                            <span class="material-symbols-rounded event-arrow" aria-hidden="true">arrow_forward</span>
                        </a>
                        <a
                            href="{{ route('events.pesan-tiket-luar', ['event' => $eventId]) }}"
                            class="ticket-category-button ticket-category-button--secondary"
                            id="ticket-luar"
                        >
                            <span class="material-symbols-rounded" aria-hidden="true">public</span>
                            Luar Kota Mojokerto
                            <span class="material-symbols-rounded event-arrow" aria-hidden="true">arrow_forward</span>
                        </a>
                    @else
                        <span class="ticket-category-button disabled" aria-disabled="true">
                            {{ $remaining <= 0 ? 'Tiket Habis' : 'Pemesanan Belum Tersedia' }}
                        </span>
                    @endif

                    <small>Jadwal spesifik dipilih pada langkah pemesanan berikutnya.</small>
                </div>
            </aside>
        </section>
    </div>
</main>

@include('components.footer')
@endsection
