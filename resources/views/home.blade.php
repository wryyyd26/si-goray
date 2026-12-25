@extends('layouts.app')

@section('title', 'Beranda | MAJA-TIX')

@section('content')
@include('components.navbar')

{{-- CSS khusus kartu event Home; tidak mengubah layout hero --}}
<!-- <link rel="stylesheet" href="{{ asset('resources/css/app.css') }}?v=1"> -->

{{-- =====================================================
    HERO SECTION — DIPERTAHANKAN
===================================================== --}}
<section class="hero-section">
    <div class="hero-container">
        <div class="hero-content">
            <h1>
                Beli Tiket Event Jadi Lebih Mudah & Praktis
                di GOR Seni Majapahit Kota Mojokerto
            </h1>
            <p>
                Temukan berbagai event olahraga, seni, dan budaya,
                serta nikmati reservasi GOR yang cepat dan aman.
            </p>
            <div class="hero-buttons">
                <a href="{{ route('events.index') }}" class="btn btn-primary">Cari Event Sekarang</a>
                <a href="{{ route('activity.reguler') }}" class="btn btn-outline">Activity Reguler</a>
            </div>
        </div>
        <div class="hero-image">
            <img src="{{ asset('images/Vector-Gor.png') }}"
                alt="Ilustrasi GOR Seni Majapahit Kota Mojokerto">
        </div>
    </div>
</section>

{{-- =====================================================
    DAFTAR EVENT DARI API — RINGKAS + TANGGAL DAN JAM
===================================================== --}}
<section class="event-section home-event-section">
    <div class="event-container">
        <div class="event-heading">
            <h2>Jelajahi Event Menarik</h2>
        </div>

        <div class="event-filters">
            <a href="{{ route('events.index') }}" class="filter-button active">Semua</a>
            <a href="{{ route('events.index', ['category' => 'Sport']) }}" class="filter-button">Sport</a>
            <a href="{{ route('events.index', ['category' => 'Seni']) }}" class="filter-button">Seni</a>
            <a href="{{ route('events.index', ['category' => 'Hiburan']) }}" class="filter-button">Hiburan</a>
        </div>

        <div class="event-grid">
            @forelse (($events ?? collect()) as $event)
                @php
                    $total = max(0, (int) ($event->total ?? 0));
                    $remaining = max(0, min((int) ($event->remaining ?? 0), $total));
                    $usedPercentage = $total > 0
                        ? min(100, max(0, (($total - $remaining) / $total) * 100))
                        : 0;

                    // Jadwal pertama dari API (tanggal terdekat, sesuai urutan API).
                    $schedule = collect($event->schedules ?? [])->first();
                    $dateValue = data_get($schedule, 'date');
                    $startTime = data_get($schedule, 'start_time');
                    $endTime = data_get($schedule, 'end_time');

                    $dateLabel = $dateValue
                        ? \Carbon\Carbon::parse($dateValue)->locale('id')->translatedFormat('d F Y')
                        : 'Tanggal belum tersedia';

                    $timeLabel = $startTime
                        ? substr((string) $startTime, 0, 5)
                        : null;

                    if ($timeLabel && $endTime) {
                        $timeLabel .= ' - ' . substr((string) $endTime, 0, 5);
                    }
                    $timeLabel = $timeLabel ? $timeLabel . ' WIB' : 'Jam belum tersedia';

                    $eventId = $event->id ?? null;
                    $wargaPrice = $event->warga_price ?? 'Gratis';
                    $wargaDiscountPercent = (int) ($event->warga_discount_percent ?? 0);
                    $isWargaFree = isset($event->is_warga_free)
                        ? (bool) $event->is_warga_free
                        : ((float) ($event->warga_price_amount ?? 0) <= 0);
                @endphp

                <article class="event-card">
                    <div class="event-image">
                        <img
                            src="{{ !empty($event->gambar) ? $event->gambar : asset('images/events/futsal.jpg') }}"
                            alt="Poster {{ $event->nama_event ?? 'Event' }}"
                            loading="lazy"
                            onerror="this.onerror=null;this.src='{{ asset('images/events/futsal.jpg') }}';"
                        >
                        <span class="event-category">{{ $event->category ?? 'Event' }}</span>
                    </div>

                    <div class="event-info">
                        <h3 title="{{ $event->nama_event ?? 'Event' }}">
                            {{ $event->nama_event ?? 'Event' }}
                        </h3>

                        {{-- Deskripsi hanya ditampilkan di halaman detail event. --}}

                        {{-- Tanggal dan jam: sebelum sisa tiket --}}
                        <div class="home-event-schedule" aria-label="Jadwal event">
                            <div class="home-event-schedule-row">
                                <span class="material-symbols-rounded" aria-hidden="true">calendar_month</span>
                                <span>{{ $dateLabel }}</span>
                            </div>
                            <div class="home-event-schedule-row">
                                <span class="material-symbols-rounded" aria-hidden="true">schedule</span>
                                <span>{{ $timeLabel }}</span>
                            </div>
                        </div>

                        <div class="event-quota">
                            <span class="material-symbols-rounded quota-icon" aria-hidden="true">confirmation_number</span>
                            <span>Kuota tersisa: {{ $remaining }} dari {{ $total }} tiket</span>
                        </div>

                        <div class="quota-progress"
                            role="progressbar"
                            aria-label="Persentase kuota tiket terpakai"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-valuenow="{{ (int) round($usedPercentage) }}">
                            <div class="quota-progress-bar" style="width: {{ $usedPercentage }}%"></div>
                        </div>

                        <div class="event-price">
                            <h3>{{ $event->price ?? 'Harga belum tersedia' }}</h3>
                            <span>Tarif Non-Warga / Normal</span>
                            <div class="event-card-warga-price {{ $isWargaFree ? 'is-free' : 'is-discount' }}">
                                @if ($isWargaFree)
                                    Warga Kota: <strong>Gratis</strong>
                                @else
                                    Warga Kota: <strong>{{ $wargaPrice }}</strong>
                                    @if ($wargaDiscountPercent > 0)
                                        <span class="event-card-discount-tag">-{{ $wargaDiscountPercent }}%</span>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="event-action">
                        <a href="{{ $eventId ? route('events.show', ['event' => $eventId]) : route('events.index') }}"
                        class="book-ticket">
                            <span class="material-symbols-rounded ticket-icon" aria-hidden="true">confirmation_number</span>
                            Lihat Event
                        </a>
                    </div>
                </article>
            @empty
                <div class="event-empty">
                    <p>Belum ada event yang tersedia saat ini.</p>
                </div>
            @endforelse
        </div>

        @if(isset($events) && $events->isNotEmpty())
            <div class="event-more">
                <a href="{{ route('events.index') }}" class="btn btn-primary">Lihat Semua Event</a>
            </div>
        @endif
    </div>
</section>

@include('components.footer')
@endsection
