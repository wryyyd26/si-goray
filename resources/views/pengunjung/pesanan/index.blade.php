@extends('layouts.app')

@section('title', 'Pesanan Saya | SI-GORAY')

@section('content')
@include('components.navbar')

<main class="pesanan-page">
    <div class="pesanan-container">

        <header class="pesanan-header">
            {{-- Pembungkus ini menjaga judul dan deskripsi tetap satu kolom. --}}
            <div class="pesanan-header-info">
                <span class="pesanan-eyebrow">
                    <span class="material-symbols-rounded" aria-hidden="true">confirmation_number</span>
                    MAJA-TIX • PESANAN
                </span>
                <h1>Pesanan <span>Saya</span></h1>
                <p>Semua tiket dan pemesanan kegiatanmu, tersimpan rapi dalam satu tempat.</p>
            </div>

            <div class="pesanan-summary" aria-label="Total pesanan">
                <div class="pesanan-summary-icon">
                    <span class="material-symbols-rounded" aria-hidden="true">receipt_long</span>
                </div>
                <div>
                    <strong>{{ $pesanan->total() }}</strong>
                    <small>Total Pesanan</small>
                </div>
            </div>
        </header>

        <section class="pesanan-content" aria-labelledby="pesanan-list-title">
            <div class="pesanan-content-header">
                <div>
                    <h2 id="pesanan-list-title">Daftar Pesanan</h2>
                    <p>Informasi singkat ditampilkan di kartu. Klik “Lihat Detail” untuk selengkapnya.</p>
                </div>
                <span class="pesanan-section-icon" aria-hidden="true">
                    <span class="material-symbols-rounded">inventory_2</span>
                </span>
            </div>

            @include('pengunjung.pesanan.daftar')
        </section>
    </div>
</main>

@include('components.footer')
@endsection
