@extends('layouts.app')

@section('title', 'Jelajahi Event | MAJA-TIX')

@section('content')
@include('components.navbar')

<link rel="stylesheet" href="{{ asset('css/events-majatix.css') }}?v=4">

@php
    $daftarEvent = collect($events ?? []);
    $kataKunci = $search ?? request('q', '');
    $kategoriAktif = $selectedCategory ?? request('category', 'Semua');

    $kategoriTersedia = collect(['Semua', 'Sport', 'Seni', 'Hiburan', 'Event'])
        ->merge($daftarEvent->pluck('category')->filter()->map(fn ($kategori) => trim((string) $kategori)))
        ->unique()
        ->values();
@endphp

<main class="events-page">
    <div class="events-page-container">
        <header class="events-page-heading">
            <span class="events-eyebrow">MAJA-TIX EVENT</span>
            <h1>Jelajahi Semua Event</h1>
            <p>Temukan dan ikuti berbagai event menarik sesuai minat dan olahraga favoritmu.</p>
        </header>

        <form action="{{ route('events.index') }}" method="GET" class="events-search">
            <span class="events-search-icon" aria-hidden="true">⌕</span>
            <input type="search" name="q" value="{{ $kataKunci }}"
                   placeholder="Cari nama event..." aria-label="Cari nama event">
            <input type="hidden" name="category" value="{{ $kategoriAktif }}">
            <button type="submit">Cari Event</button>
        </form>

        <section class="events-filter-section" aria-label="Filter kategori event">
            <div class="events-filter-heading">
                <h2>Kategori Event</h2>
                <span>{{ $daftarEvent->count() }} event ditemukan</span>
            </div>
            <div class="events-page-filters">
                @foreach ($kategoriTersedia as $kategori)
                    <a href="{{ route('events.index', ['category' => $kategori, 'q' => $kataKunci]) }}"
                       class="events-filter {{ $kategoriAktif === $kategori ? 'active' : '' }}"
                       @if ($kategoriAktif === $kategori) aria-current="page" @endif>
                        {{ $kategori }}
                    </a>
                @endforeach
            </div>
        </section>

        <section class="events-list-section" aria-label="Daftar event">
            <div class="event-grid">
                @forelse ($daftarEvent as $event)
                    @php
                        $id = $event['id'] ?? null;
                        $title = $event['title'] ?? 'Event';
                        $image = $event['image'] ?? $event['image_url'] ?? '';
                        $category = $event['category'] ?? 'Event';
                        // Jadwal pertama sesuai data API yang juga digunakan halaman detail.
                        $schedules = collect($event['schedules'] ?? []);
                        $schedule = (array) ($schedules->first() ?? []);
                        $rawDate = $schedule['date'] ?? null;
                        $rawStart = $schedule['start_time'] ?? null;
                        $rawEnd = $schedule['end_time'] ?? null;

                        $eventDateText = 'Tanggal belum tersedia';
                        if ($rawDate) {
                            try {
                                $eventDateText = \Carbon\Carbon::parse($rawDate)
                                    ->locale('id')->translatedFormat('d F Y');
                            } catch (\Throwable $e) {
                                $eventDateText = 'Tanggal belum tersedia';
                            }
                        }

                        $formatEventTime = static function ($time) {
                            if (!$time) return null;
                            try {
                                return \Carbon\Carbon::parse($time)->format('H:i');
                            } catch (\Throwable $e) {
                                return null;
                            }
                        };
                        $startLabel = $formatEventTime($rawStart);
                        $endLabel = $formatEventTime($rawEnd);
                        $eventTimeText = $startLabel
                            ? $startLabel . ($endLabel ? '–' . $endLabel : '') . ' WIB'
                            : 'Jam belum tersedia';
                        $remaining = max(0, (int) ($event['remaining'] ?? 0));
                        $total = max(0, (int) ($event['total'] ?? 0));
                        $used = max(0, $total - $remaining);
                        $progress = $total > 0 ? min(100, ($used / $total) * 100) : 0;

                        $price = $event['price'] ?? null;
                        if ($price === null || $price === '') {
                            $priceAmount = $event['price_amount'] ?? null;
                            $price = $priceAmount !== null
                                ? ((float) $priceAmount <= 0 ? 'Gratis' : 'Rp ' . number_format((float) $priceAmount, 0, ',', '.'))
                                : 'Harga belum tersedia';
                        }

                        $wargaPrice = $event['warga_price'] ?? 'Gratis';
                        $wargaPriceAmount = (float) ($event['warga_price_amount'] ?? 0);
                        $wargaDiscountPercent = (int) ($event['warga_discount_percent'] ?? 0);
                        $isWargaFree = array_key_exists('is_warga_free', $event)
                            ? (bool) $event['is_warga_free']
                            : ($wargaPriceAmount <= 0);

                        // Ubah URL gambar localhost menjadi host yang bisa diakses perangkat lain.
                        if (is_string($image) && $image !== '') {
                            $backendUrl = rtrim(config('services.backend.url') ?: url('/'), '/');
                            if (str_starts_with($image, 'http://localhost:8000/') || str_starts_with($image, 'http://127.0.0.1:8000/')) {
                                $image = preg_replace('#^http://(localhost|127\.0\.0\.1):8000/#', $backendUrl . '/', $image);
                            } elseif (!str_starts_with($image, 'http://') && !str_starts_with($image, 'https://')) {
                                $image = $backendUrl . '/' . ltrim($image, '/');
                            }
                        }
                    @endphp

                    <article class="event-card">
                        <div class="event-image">
                            <img src="{{ $image ?: asset('images/events/futsal.jpg') }}"
                                alt="Gambar {{ $title }}" loading="lazy"
                                onerror="this.onerror=null;this.src='{{ asset('images/events/futsal.jpg') }}';">
                            <span class="event-category">{{ $category }}</span>
                        </div>

                        <div class="event-info">
                            <h3 title="{{ $title }}">{{ $title }}</h3>
                            {{-- Tanggal dan jam ditampilkan sebelum informasi sisa tiket. --}}
                            <div class="event-schedule" aria-label="Jadwal event">
                                <div class="event-schedule-item">
                                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="3" y="5" width="18" height="16" rx="2" />
                                        <path d="M16 3v4M8 3v4M3 10h18" />
                                    </svg>
                                    <span>{{ $eventDateText }}</span>
                                </div>
                                <div class="event-schedule-item">
                                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="9" />
                                        <path d="M12 7v5l3 2" />
                                    </svg>
                                    <span>{{ $eventTimeText }}</span>
                                </div>
                            </div>
                            {{-- Deskripsi lengkap hanya ditampilkan di halaman detail event. --}}
                            <div class="event-quota">
                                <span class="quota-icon" aria-hidden="true">▣</span>
                                <span>Kuota tersisa: {{ $remaining }} dari {{ $total }} tiket</span>
                            </div>
                            <div class="quota-progress" role="progressbar"
                                aria-label="Persentase kuota tiket terpakai"
                                aria-valuemin="0" aria-valuemax="100"
                                aria-valuenow="{{ (int) round($progress) }}">
                                <div class="quota-progress-bar" style="width: {{ $progress }}%"></div>
                            </div>
                            <div class="event-price">
                                <h3>{{ $price }}</h3>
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
                            @if ($remaining > 0 && $id)
                                <a href="{{ route('events.show', ['event' => $id]) }}" class="book-ticket">
                                    <span class="ticket-icon" aria-hidden="true">🎟</span>
                                    Pesan Tiket
                                </a>
                            @else
                                <span class="book-ticket disabled" aria-disabled="true">
                                    {{ $remaining > 0 ? 'Event tidak tersedia' : 'Tiket Habis' }}
                                </span>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="events-empty">
                        <h3>Event tidak ditemukan</h3>
                        <p>Coba gunakan kata kunci atau kategori yang berbeda.</p>
                        <a href="{{ route('events.index') }}">Lihat Semua Event</a>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</main>

@include('components.footer')
@endsection
