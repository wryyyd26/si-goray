@extends('layouts.app')

@section('title', 'Jelajahi GOR 3D & AR | MAJA-TIX')

@section('content')

@include('components.navbar')

@php
    $arCssVersion = file_exists(public_path('css/gor-ar.css')) ? filemtime(public_path('css/gor-ar.css')) : 1;
    $arJsVersion = file_exists(public_path('js/gor-ar.js')) ? filemtime(public_path('js/gor-ar.js')) : 1;
    $arModelVersion = file_exists(public_path('models/denah-gor.glb')) ? filemtime(public_path('models/denah-gor.glb')) : 1;
@endphp

{{-- CSS HALAMAN AR --}}
<link
    rel="stylesheet"
    href="{{ asset('css/gor-ar.css') }}?v={{ $arCssVersion }}"
>

<main class="gor-ar-page">

    <div class="gor-ar-container">

        {{-- ========================================
             HEADER HALAMAN
        ========================================= --}}

        <header class="gor-ar-heading">

            <a
                href="{{ route('home') }}"
                class="gor-ar-back"
            >
                &larr; Kembali ke Beranda
            </a>

            <span class="gor-ar-kicker">
                GOR SENI MAJAPAHIT
            </span>

            <h1>
                Jelajahi GOR dalam 3D &amp; AR
            </h1>

            <p>
                Kenali denah dan fasilitas GOR melalui model 3D interaktif. Putar, perbesar,
                dan jelajahi bangunan dari berbagai sudut. Pada HP Android maupun iPhone,
                kamu juga dapat menampilkan miniatur GOR langsung melalui kamera Augmented Reality.
            </p>

        </header>

        {{-- ========================================
             CARD VIEWER 3D / AR
        ========================================= --}}

        <section class="gor-ar-card">

            <div class="gor-ar-card-header">

                <div>
                    <h2>Denah 3D GOR</h2>

                    <p>
                        Model interaktif fasilitas GOR Seni Majapahit.
                    </p>
                </div>

                <span class="gor-ar-indicator">
                    3D &amp; AUGMENTED REALITY
                </span>

            </div>

            {{-- ====================================
                 VIEWER 3D + KAMERA AR FALLBACK
            ===================================== --}}

            <div
                id="gor-3d-viewer"
                class="gor-ar-viewer"
            >

                {{-- LAYER KAMERA BELAKANG (FALLBACK AR UNTUK SEMUA ANDROID/HP) --}}
                <video
                    id="gor-camera-video"
                    class="gor-ar-camera-video"
                    autoplay
                    muted
                    playsinline
                    hidden
                ></video>

                {{-- OVERLAY KELUAR MODE KAMERA AR / FULLSCREEN --}}
                <button
                    type="button"
                    id="gor-camera-close"
                    class="gor-ar-camera-close"
                    hidden
                    aria-label="Tutup mode kamera AR"
                >
                    <span class="material-symbols-rounded" aria-hidden="true">close</span>
                    Tutup Kamera AR
                </button>

                {{-- LOADING + PROGRESS BAR --}}
                <div
                    id="gor-ar-loading"
                    class="gor-ar-loading"
                    role="status"
                >
                    <div class="gor-ar-loading-box">
                        <span id="gor-ar-loading-text">Memuat model 3D GOR...</span>
                        <div class="gor-ar-progress-track" aria-hidden="true">
                            <div id="gor-ar-progress-fill" class="gor-ar-progress-fill"></div>
                        </div>
                        <small id="gor-ar-progress-percent">0%</small>
                    </div>
                </div>

                {{-- ====================================
                     MODEL VIEWER (ANDROID SCENE VIEWER + WEBXR + iOS QUICK LOOK)
                ===================================== --}}

                <model-viewer
                    id="gor-model"

                    src="{{ asset('models/denah-gor.glb') }}?v={{ $arModelVersion }}"

                    alt="Miniatur 3D GOR Seni Majapahit"

                    ar
                    ar-modes="scene-viewer webxr quick-look"
                    ar-placement="floor"
                    ar-scale="auto"

                    camera-controls
                    camera-orbit="35deg 65deg auto"
                    min-camera-orbit="auto auto 40%"
                    max-camera-orbit="auto auto 240%"
                    touch-action="pan-y"

                    auto-rotate
                    rotation-per-second="10deg"

                    shadow-intensity="1"
                    exposure="1"
                    environment-image="neutral"

                    loading="eager"
                    reveal="auto"
                    interaction-prompt="auto"
                >

                    {{-- TOMBOL AR BAWAAN (NATIVE SCENE VIEWER / WEBXR / QUICK LOOK) --}}
                    <button
                        type="button"
                        id="gor-ar-launch"
                        class="gor-ar-launch"
                        slot="ar-button"
                        aria-label="Lihat miniatur GOR dalam AR"
                    >
                        <span class="material-symbols-rounded" aria-hidden="true">view_in_ar</span>
                        Lihat dalam AR
                    </button>

                    {{-- PANDUAN DETEKSI PERMUKAAN (MODE WEBXR) --}}
                    <div
                        id="gor-ar-surface-guide"
                        class="gor-ar-surface-guide"
                        aria-hidden="true"
                        hidden
                    >
                        <span class="material-symbols-rounded" aria-hidden="true">crop_free</span>
                        Arahkan kamera ke lantai atau meja yang datar.
                        Gerakkan HP perlahan agar permukaan dapat dikenali.
                    </div>

                </model-viewer>

                {{-- TOMBOL FALLBACK KAMERA AR (TAMPIL OTOMATIS JIKA NATIVE AR TIDAK DIDUKUNG DI HP) --}}
                <button
                    type="button"
                    id="gor-camera-ar-fallback"
                    class="gor-ar-launch gor-ar-launch--camera"
                    hidden
                    aria-label="Buka miniatur GOR dengan Kamera AR"
                >
                    <span class="material-symbols-rounded" aria-hidden="true">photo_camera</span>
                    Buka Kamera AR
                </button>

            </div>

            {{-- ========================================
                 TOOLBAR KONTROL 3D & KAMERA
            ========================================= --}}

            <div class="gor-ar-toolbar">

                <div class="gor-ar-controls-group">
                    <button
                        type="button"
                        id="gor-reset-view"
                        class="gor-ar-control-btn"
                    >
                        <span class="material-symbols-rounded" aria-hidden="true">restart_alt</span>
                        Reset
                    </button>

                    <button
                        type="button"
                        id="gor-toggle-rotate"
                        class="gor-ar-control-btn is-active"
                        aria-pressed="true"
                    >
                        <span class="material-symbols-rounded" aria-hidden="true">autorenew</span>
                        <span data-rotate-label>Putar Otomatis</span>
                    </button>

                    <button
                        type="button"
                        id="gor-camera-mode-btn"
                        class="gor-ar-control-btn"
                        title="Tampilkan model 3D langsung di atas kamera belakang HP"
                    >
                        <span class="material-symbols-rounded" aria-hidden="true">photo_camera</span>
                        <span data-camera-label>Mode Kamera AR</span>
                    </button>

                    <button
                        type="button"
                        id="gor-fullscreen-btn"
                        class="gor-ar-control-btn"
                    >
                        <span class="material-symbols-rounded" aria-hidden="true">fullscreen</span>
                        <span data-fullscreen-label>Layar Penuh</span>
                    </button>
                </div>

                <div class="gor-ar-presets" aria-label="Sudut pandang cepat">
                    <button type="button" class="gor-ar-preset-btn is-active" data-camera-preset="isometric">Isometrik</button>
                    <button type="button" class="gor-ar-preset-btn" data-camera-preset="top">Tampak Atas</button>
                    <button type="button" class="gor-ar-preset-btn" data-camera-preset="front">Tampak Depan</button>
                </div>

            </div>

            {{-- ========================================
                 STATUS AR & DETEKSI PERANGKAT
            ========================================= --}}

            <p
                id="gor-ar-status"
                class="gor-ar-status"
                role="status"
                aria-live="polite"
            >
                Memuat model 3D GOR...
            </p>

            <div
                id="gor-ar-compat-note"
                class="gor-ar-compat-note"
                hidden
            ></div>

            {{-- ========================================
                 PERSYARATAN AR
            ========================================= --}}

            <p class="gor-ar-requirements">
                <strong>Dukungan perangkat:</strong> Android (Chrome + Google Play Services for AR / Mode Kamera AR),
                iPhone (Safari AR Quick Look), dan viewer 3D interaktif di komputer/tablet.
                Pastikan halaman dibuka melalui <strong>HTTPS</strong> untuk mengaktifkan kamera dan AR penuh.
            </p>

        </section>

        {{-- ========================================
             PANDUAN PENGGUNAAN
        ========================================= --}}

        <section class="gor-ar-guide">

            <h2>Cara Menggunakan</h2>

            <div class="gor-ar-guide-grid">

                {{-- PUTAR MODEL --}}
                <article class="gor-ar-guide-item">
                    <span class="material-symbols-rounded" aria-hidden="true">3d_rotation</span>
                    <h3>Putar Model</h3>
                    <p>
                        Geser model menggunakan jari atau mouse untuk melihat
                        setiap sisi bangunan GOR, atau gunakan tombol sudut pandang cepat.
                    </p>
                </article>

                {{-- ZOOM MODEL --}}
                <article class="gor-ar-guide-item">
                    <span class="material-symbols-rounded" aria-hidden="true">zoom_in</span>
                    <h3>Perbesar Model</h3>
                    <p>
                        Gunakan scroll pada komputer atau gerakan mencubit dua jari pada HP
                        untuk memperbesar maupun memperkecil denah bangunan.
                    </p>
                </article>

                {{-- AUGMENTED REALITY --}}
                <article class="gor-ar-guide-item">
                    <span class="material-symbols-rounded" aria-hidden="true">view_in_ar</span>
                    <h3>Mode AR (Android &amp; iPhone)</h3>
                    <p>
                        Tekan tombol <strong>Lihat dalam AR</strong> lalu arahkan kamera ke lantai atau meja datar.
                        Jika HP Android belum mendukung ARCore, gunakan tombol <strong>Mode Kamera AR</strong>
                        untuk menampilkan miniatur 3D langsung di atas kamera belakang.
                    </p>
                </article>

            </div>

        </section>

    </div>

</main>

@include('components.footer')

{{-- ========================================
     LIBRARY MODEL VIEWER (VERSI STABIL TERPIN)
========================================= --}}

<script
    type="module"
    src="https://cdn.jsdelivr.net/npm/@google/model-viewer@4.0.0/dist/model-viewer.min.js"
></script>

{{-- ========================================
     JAVASCRIPT MAJA-TIX AR
========================================= --}}

<script
    defer
    src="{{ asset('js/gor-ar.js') }}?v={{ $arJsVersion }}"
></script>

@endsection
