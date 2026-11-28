@extends('layouts.app')

@section('title', 'Tentang MAJA-TIX | SI-GORAY')

@section('content')
@include('components.navbar')

{{-- CSS khusus halaman Tentang; tidak bergantung pada Vite dev server. --}}
<link rel="stylesheet" href="{{ asset('css/about-majatix.css') }}">

<main id="majatix-about-page" class="majatix-about-page">

    {{-- HERO --}}
    <section class="majatix-about-hero" aria-labelledby="about-hero-title">
        <div class="majatix-about-container majatix-about-hero-grid">
            <div class="majatix-about-hero-copy">
                <span class="majatix-about-eyebrow">
                    <span class="majatix-about-eyebrow-dot" aria-hidden="true"></span>
                    TENTANG MAJA-TIX
                </span>

                <h1 id="about-hero-title">Kenali MAJA-TIX <span>Lebih Dekat</span></h1>
                <p>
                    MAJA-TIX adalah platform resmi untuk pembelian e-ticket dan reservasi fasilitas
                    di GOR Seni Majapahit, Kota Mojokerto. Kami hadir untuk memberikan akses kegiatan
                    olahraga, seni, dan budaya yang cepat, aman, dan transparan dalam satu genggaman.
                </p>

                <div class="majatix-about-hero-actions">
                    <a href="{{ url('/events') }}" class="majatix-about-button majatix-about-button-primary">
                        Jelajahi Event
                        <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 12h14M13 6l6 6-6 6" />
                        </svg>
                    </a>
                    <span class="majatix-about-hero-note">Olahraga · Seni · Budaya</span>
                </div>
            </div>

            <div class="majatix-about-hero-visual">
                <div class="majatix-about-photo-frame majatix-about-photo-frame-hero">
                    <img
                        src="{{ asset('storage/images/kegiatan.jpg') }}"
                        alt="Kegiatan olahraga, seni, dan budaya bersama MAJA-TIX"
                        width="720"
                        height="560"
                        loading="eager"
                        decoding="async"
                    >
                    <div class="majatix-about-photo-caption">
                        <span class="majatix-about-caption-mark" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 10.5 12 3l9 7.5V21H3V10.5Z"/><path d="M9 21v-7h6v7"/>
                            </svg>
                        </span>
                        <span><strong>GOR Seni Majapahit</strong><small>Kota Mojokerto</small></span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- TENTANG PLATFORM --}}
    <section class="majatix-about-intro" aria-labelledby="about-platform-title">
        <div class="majatix-about-container majatix-about-intro-grid">
            <div class="majatix-about-intro-visual">
                <div class="majatix-about-photo-frame majatix-about-photo-frame-intro">
                    <img
                        src="{{ asset('storage/images/platform.jpg') }}"
                        alt="Platform digital MAJA-TIX"
                        width="720"
                        height="560"
                        loading="lazy"
                        decoding="async"
                    >
                </div>
            </div>

            <div class="majatix-about-intro-copy">
                <span class="majatix-about-eyebrow">
                    <span class="majatix-about-eyebrow-dot" aria-hidden="true"></span>
                    MAJA-TIX
                </span>
                <h2 id="about-platform-title">Satu Platform untuk <span>Berbagai Event</span></h2>
                <p>
                    MAJA-TIX hadir sebagai sarana digital untuk menghubungkan penyelenggara event
                    dengan masyarakat. Melalui platform ini, pengguna dapat melihat informasi kegiatan,
                    mengetahui detail event, dan melakukan pemesanan tiket dengan lebih mudah.
                </p>
                <p>
                    Kami berupaya menghadirkan pengalaman reservasi event yang informatif, praktis,
                    dan mudah diakses melalui berbagai perangkat.
                </p>
            </div>
        </div>
    </section>

    {{-- LAYANAN --}}
    <section class="majatix-about-services" aria-labelledby="about-services-title">
        <div class="majatix-about-container">
            <div class="majatix-about-section-heading">
                <span class="majatix-about-eyebrow">
                    <span class="majatix-about-eyebrow-dot" aria-hidden="true"></span>
                    LAYANAN KAMI
                </span>
                <h2 id="about-services-title">Apa yang Bisa <span>Kamu Lakukan?</span></h2>
                <p>Berbagai kemudahan untuk menemukan dan mengikuti event dalam satu platform.</p>
            </div>

            <div class="majatix-about-service-grid">
                <article class="majatix-about-service-card">
                    <div class="majatix-about-service-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="10.8" cy="10.8" r="6.5"/><path d="m16 16 5 5"/>
                        </svg>
                    </div>
                    <h3>Jelajahi Event</h3>
                    <p>Temukan berbagai event berdasarkan kategori dan informasi kegiatan yang tersedia.</p>
                </article>

                <article class="majatix-about-service-card">
                    <div class="majatix-about-service-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 5h16v5a2 2 0 0 0 0 4v5H4v-5a2 2 0 0 0 0-4V5Z"/><path d="M12 5v14" stroke-dasharray="2.5 2.5"/>
                        </svg>
                    </div>
                    <h3>Reservasi Tiket</h3>
                    <p>Akses proses pemesanan tiket event melalui platform secara praktis.</p>
                </article>

                <article class="majatix-about-service-card">
                    <div class="majatix-about-service-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>
                        </svg>
                    </div>
                    <h3>Informasi Lokasi</h3>
                    <p>Ketahui lokasi dan informasi pelaksanaan event untuk membantu persiapan kunjungan.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- AJAKAN --}}
    <section class="majatix-about-cta" aria-labelledby="about-cta-title">
        <div class="majatix-about-container">
            <div class="majatix-about-cta-box">
                <div class="majatix-about-cta-copy">
                    <span class="majatix-about-cta-label">MULAI JELAJAHI MAJA-TIX</span>
                    <h2 id="about-cta-title">Temukan Event Favoritmu</h2>
                    <p>Mulai jelajahi berbagai kegiatan menarik bersama MAJA-TIX.</p>
                </div>
                <a href="{{ url('/events') }}" class="majatix-about-button majatix-about-button-primary">
                    Lihat Semua Event
                    <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14M13 6l6 6-6 6" />
                    </svg>
                </a>
            </div>
        </div>
    </section>
</main>

@include('components.footer')
@endsection
