@extends('layouts.app')

@section('content')
@include('components.navbar')

@php
$title = $event['title'] ?? 'Detail Event';
$description = $event['description'] ?? '';
$image = $event['image'] ?? $event['image_url'] ?? '';
$remaining = max(0, (int) ($event['remaining'] ?? 0));
$total = max(0, (int) ($event['total'] ?? 0));

$normalPrice = $event['price'] ?? null;
$normalPriceAmount = isset($event['price_amount']) ? (float) $event['price_amount'] : null;
$wargaPrice = $event['warga_price'] ?? 'Gratis';
$wargaPriceAmount = (float) ($event['warga_price_amount'] ?? 0);
$wargaDiscountPercent = (int) ($event['warga_discount_percent'] ?? 0);
$isWargaFree = array_key_exists('is_warga_free', $event)
    ? (bool) $event['is_warga_free']
    : ($wargaPriceAmount <= 0);

$schedules = $event['schedules'] ?? [];
$schedule = $schedules[0] ?? [];

$date = $schedule['date'] ?? null;
$startTime = $schedule['start_time'] ?? null;
$endTime = $schedule['end_time'] ?? null;

if ($date) {
$date = \Illuminate\Support\Carbon::parse($date)
->locale('id')
->translatedFormat('l, d F Y');
} else {
$date = 'Jadwal belum tersedia';
}

if ($startTime) {
$time = substr($startTime, 0, 5);

if ($endTime) {
$time .= '–' . substr($endTime, 0, 5);
}

$time .= ' WIB';
} else {
$time = 'Waktu belum tersedia';
}

if ($image && preg_match('~^http://(?:localhost|127\.0\.0\.1):8000/~', $image)) {
$image = preg_replace(
'~^http://(?:localhost|127\.0\.0\.1):8000/~',
rtrim(url('/'), '/') . '/',
$image
);
} elseif ($image
&& !str_starts_with($image, 'http://')
&& !str_starts_with($image, 'https://')) {
$image = asset($image);
}
@endphp

<main class="booking-page">
    <div class="booking-container">

        {{-- Header --}}
        <div class="booking-header">
            <a
                href="{{ !empty($event['id'])
        ? route('events.show', ['event' => $event['id']])
        : url('/events') }}"
                class="booking-back">
                ← Kembali ke Detail Event
            </a>

            <h1>Form Pembelian Tiket</h1>
            <p>Lengkapi data diri untuk memesan tiket {{ $title }}.</p>
        </div>

        <div class="booking-content">

            {{-- Informasi Event --}}
            <section class="booking-event-info">
                <img
                    src="{{ $image ?: asset('images/events/futsal.jpg') }}"
                    alt="Poster {{ $title }}"
                    onerror="this.onerror=null; this.src='{{ asset('images/events/futsal.jpg') }}';">

                <div class="booking-event-text">
                    <h2>{{ $title }}</h2>
                    <p>{{ $description ?: 'Informasi event' }}</p>
                    <p>📅 {{ $date }}</p>
                    <p>🕒 {{ $time }}</p>
                    <p>📍 {{ $event['location'] ?? 'GOR A. Yani, Kota Mojokerto' }}</p>
                    <p>🎟️ Sisa {{ $remaining }} dari {{ $total }} tiket</p>

                    <div class="booking-price {{ $isWargaFree ? 'is-free' : 'is-discount' }}">
                        <div class="booking-price-copy">
                            <span>Tiket Warga Kota Mojokerto</span>
                            @if (!$isWargaFree && $wargaDiscountPercent > 0 && $normalPrice && $normalPriceAmount !== null && $normalPriceAmount > $wargaPriceAmount)
                                <small class="booking-price-meta">
                                    <span class="booking-price-discount-pill">Hemat {{ $wargaDiscountPercent }}%</span>
                                    <span class="booking-price-strike">{{ $normalPrice }}</span>
                                </small>
                            @endif
                        </div>
                        <strong>{{ $isWargaFree ? 'GRATIS' : $wargaPrice }}</strong>
                    </div>

                    @if (!$isWargaFree)
                        <p class="booking-price-note">
                            Event ini menerapkan tarif khusus berbayar untuk Warga Kota Mojokerto. Setelah mengirim data diri, Anda akan diarahkan ke tahap pembayaran.
                        </p>
                    @endif
                </div>
            </section>

            {{-- Form Pemesan --}}
            <section class="booking-form-section">
                <h2>Data Pemesan</h2>
                <p>Pastikan data yang kamu masukkan benar.</p>

                @if (session('error'))
                <div class="booking-error">
                    {{ session('error') }}
                </div>
                @endif

                @if ($errors->any())
                <div class="booking-error">
                    <ul>
                        @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @if ($remaining > 0)
                <form
                    action="{{ route('events.booking.submit.warga') }}"
                    method="POST">
                    @csrf

                    <input
                        type="hidden"
                        name="event_id"
                        value="{{ $event['id'] ?? '' }}">
                    {{-- Pilih jadwal secara eksplisit; tidak otomatis memesan schedules[0]. --}}
                    <div class="form-group">
                        <label for="event_schedule_id">Jadwal Event</label>
                        <select id="event_schedule_id" name="event_schedule_id" required>
                            <option value="">-- Pilih jadwal --</option>
                            @foreach (($event['schedules'] ?? []) as $pilihanJadwal)
                                @php
                                    $sisaJadwal = (int) ($pilihanJadwal['remaining'] ?? 0);
                                    $akhirJadwal = \Illuminate\Support\Carbon::parse(($pilihanJadwal['date'] ?? '1970-01-01').' '.($pilihanJadwal['end_time'] ?? '00:00'), config('app.timezone'));
                                    $tidakTersedia = $sisaJadwal <= 0 || $akhirJadwal->lte(now());
                                @endphp
                                <option value="{{ $pilihanJadwal['id'] ?? '' }}" @selected(old('event_schedule_id') === ($pilihanJadwal['id'] ?? null)) @disabled($tidakTersedia)>
                                    {{ $pilihanJadwal['date'] ?? '' }} | {{ $pilihanJadwal['start_time'] ?? '' }} - {{ $pilihanJadwal['end_time'] ?? '' }} WIB (Sisa {{ $sisaJadwal }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="nama_lengkap">Nama Lengkap</label>
                        <input
                            type="text"
                            id="nama_lengkap"
                            name="nama_lengkap"
                            value="{{ old('nama_lengkap') }}"
                            placeholder="Masukkan nama sesuai identitas"
                            autocomplete="name"
                            maxlength="255"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="nik">NIK</label>
                        <input
                            type="text"
                            id="nik"
                            name="nik"
                            value="{{ old('nik') }}"
                            placeholder="Masukkan 16 digit NIK"
                            inputmode="numeric"
                            minlength="16"
                            maxlength="16"
                            pattern="[0-9]{16}"
                            required>
                        <small>NIK harus terdiri dari 16 digit.</small>
                    </div>

                    {{-- TANGGAL LAHIR --}}
                    <div class="form-group">
                        <label for="tanggal_lahir">Tanggal Lahir</label>
                        <input
                            type="date"
                            id="tanggal_lahir"
                            name="tanggal_lahir"
                            value="{{ old('tanggal_lahir') }}"
                            max="{{ date('Y-m-d') }}"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="contoh@email.com"
                            autocomplete="email"
                            maxlength="255"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="nomor_hp">Nomor HP</label>
                        <input
                            type="tel"
                            id="nomor_hp"
                            name="nomor_hp"
                            value="{{ old('nomor_hp') }}"
                            placeholder="Contoh: 081234567890"
                            autocomplete="tel"
                            maxlength="20"
                            required>
                    </div>

                    <button type="submit" class="booking-submit">
                        Lanjutkan Pemesanan
                    </button>
                </form>
                @else
                <div class="booking-error">
                    Maaf, tiket untuk event ini sudah habis atau
                    kuota belum tersedia.
                </div>
                @endif
            </section>

        </div>
    </div>
</main>

@include('components.footer')
@endsection