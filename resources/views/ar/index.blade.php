
@extends('layouts.app')

@section('title', 'Jelajahi GOR 3D & AR | SI-GORAY')

@section('content')

@include('components.navbar')

{{-- CSS HALAMAN AR --}}
<link
    rel="stylesheet"
    href="{{ asset('css/gor-ar.css') }}"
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
                Jelajahi GOR dalam 3D & AR
            </h1>

            <p>
                Kenali denah dan fasilitas GOR melalui
                model 3D interaktif. Putar, perbesar,
                dan jelajahi bangunan dari berbagai sudut.

                Pada HP yang mendukung Augmented Reality,
                kamu juga dapat menampilkan miniatur GOR
                langsung di lingkungan nyata.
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
                        Model interaktif fasilitas
                        GOR Seni Majapahit.
                    </p>
                </div>

                <span class="gor-ar-indicator">
                    3D & AUGMENTED REALITY
                </span>

            </div>

            {{-- ====================================
                 VIEWER
            ===================================== --}}

            <div
                id="gor-3d-viewer"
                class="gor-ar-viewer"
                style="position: relative;"
            >

                {{-- LOADING --}}

                <div
                    id="gor-ar-loading"
                    class="gor-ar-loading"
                    role="status"
                >
                    Memuat model 3D GOR...
                </div>

                {{-- ====================================
                     MODEL VIEWER
                ===================================== --}}

                <model-viewer
                    id="gor-model"

                    src="{{ asset('models/denah-gor.glb') }}"

                    alt="Miniatur 3D GOR Seni Majapahit"

                    ar
                    ar-modes="webxr scene-viewer quick-look"
                    ar-placement="floor"
                    ar-scale="auto"

                    scale="0.1 0.1 0.1"

                    camera-controls
                    touch-action="pan-y"

                    auto-rotate
                    rotation-per-second="10deg"

                    shadow-intensity="1"
                    exposure="1"

                    loading="eager"
                    reveal="auto"

                    style="
                        display: block;
                        width: 100%;
                        height: 100%;
                        min-height: 350px;
                        background: transparent;
                    "
                >

                    {{-- ================================
                         TOMBOL LIHAT DALAM AR
                    ================================= --}}

                    <button
                        type="button"
                        id="gor-ar-launch"
                        class="gor-ar-launch"
                        slot="ar-button"
                        aria-label="Lihat miniatur GOR dalam AR"
                    >

                        <span
                            class="material-symbols-rounded"
                            aria-hidden="true"
                        >
                            view_in_ar
                        </span>

                        Lihat dalam AR

                    </button>

                    {{-- ================================
                         PANDUAN DETEKSI PERMUKAAN
                    ================================= --}}

                    <div
                        id="gor-ar-surface-guide"
                        class="gor-ar-surface-guide"
                        aria-hidden="true"
                        hidden
                    >

                        <span
                            class="material-symbols-rounded"
                            aria-hidden="true"
                        >
                            crop_free
                        </span>

                        Arahkan kamera ke lantai
                        atau meja yang datar.

                        Gerakkan HP perlahan agar
                        permukaan dapat dikenali.

                    </div>

                </model-viewer>

            </div>

            {{-- ========================================
                 TOOLBAR
            ========================================= --}}

            <div class="gor-ar-toolbar">

                <button
                    type="button"
                    id="gor-reset-view"
                    class="gor-ar-reset"
                >

                    <span
                        class="material-symbols-rounded"
                        aria-hidden="true"
                    >
                        restart_alt
                    </span>

                    Atur Ulang Tampilan

                </button>

                <span class="gor-ar-toolbar-hint">
                    Putar dengan satu jari,
                    zoom dengan dua jari.
                </span>

            </div>

            {{-- ========================================
                 STATUS AR
            ========================================= --}}

            <p
                id="gor-ar-status"
                class="gor-ar-status"
                role="status"
                aria-live="polite"
            >
                Memuat model 3D GOR...
            </p>

            {{-- ========================================
                 PERSYARATAN AR
            ========================================= --}}

            <p class="gor-ar-requirements">
                Mode AR tersedia pada HP dan browser
                yang kompatibel.

                Gunakan HTTPS untuk mengaktifkan
                fitur Augmented Reality.

                Pada iPhone, gunakan Safari
                untuk dukungan AR Quick Look.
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

                    <span
                        class="material-symbols-rounded"
                        aria-hidden="true"
                    >
                        3d_rotation
                    </span>

                    <h3>Putar Model</h3>

                    <p>
                        Geser model menggunakan jari
                        atau mouse untuk melihat
                        setiap sisi bangunan GOR.
                    </p>

                </article>

                {{-- ZOOM MODEL --}}

                <article class="gor-ar-guide-item">

                    <span
                        class="material-symbols-rounded"
                        aria-hidden="true"
                    >
                        zoom_in
                    </span>

                    <h3>Perbesar Model</h3>

                    <p>
                        Gunakan scroll pada komputer
                        atau gerakan mencubit pada HP
                        untuk memperbesar maupun
                        memperkecil model.
                    </p>

                </article>

                {{-- AUGMENTED REALITY --}}

                <article class="gor-ar-guide-item">

                    <span
                        class="material-symbols-rounded"
                        aria-hidden="true"
                    >
                        view_in_ar
                    </span>

                    <h3>Mode AR</h3>

                    <p>
                        Tekan tombol Lihat dalam AR.

                        Arahkan kamera ke permukaan
                        datar seperti meja atau lantai.

                        Ikuti petunjuk di layar
                        untuk menempatkan miniatur GOR.

                        Jika perangkat mendukung,
                        gunakan dua jari untuk
                        mengubah ukurannya.
                    </p>

                </article>

            </div>

        </section>

    </div>

</main>

@include('components.footer')

{{-- ========================================
     LIBRARY MODEL VIEWER
========================================= --}}

<script
    type="module"
    src="https://cdn.jsdelivr.net/npm/@google/model-viewer/dist/model-viewer.min.js"
></script>

{{-- ========================================
    JAVASCRIPT SI-GORAY
========================================= --}}

<script
    defer
    src="{{ asset('js/gor-ar.js') }}"
></script>

@endsection
