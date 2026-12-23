@extends('layouts.app')

@section('title', 'Hubungi Kami | MAJA-TIX')

@section('content')
@include('components.navbar')

{{-- CSS khusus halaman kontak: tidak bergantung pada build Vite. --}}
<link rel="stylesheet" href="{{ asset('css/contact-majatix.css') }}">

<main class="majatix-contact-page">
    <div class="mc-container">

        <header class="mc-hero">
            <span class="mc-eyebrow">
                <span class="mc-eyebrow-dot" aria-hidden="true"></span>
                HUBUNGI MAJA-TIX
            </span>
            <h1>Ada Pertanyaan? <span>Hubungi Kami.</span></h1>
            <p>
                Punya pertanyaan seputar reservasi GOR atau tiket event?
                Sampaikan pesanmu melalui formulir berikut.
            </p>
        </header>

        <div class="mc-layout">
            {{-- PANEL INFORMASI --}}
            <section class="mc-info-panel" aria-labelledby="mc-info-heading">
                <div class="mc-section-heading">
                    <span class="mc-heading-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z"/></svg>
                    </span>
                    <div>
                        <h2 id="mc-info-heading">Informasi Kontak</h2>
                        <p>Pilih saluran komunikasi yang kamu butuhkan.</p>
                    </div>
                </div>

                <div class="mc-contact-list">
                    <div class="mc-contact-item">
                        <div class="mc-contact-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="4.5" width="19" height="15" rx="3"/><path d="m3.5 6 8.5 7 8.5-7"/></svg>
                        </div>
                        <div class="mc-contact-copy">
                            <h3>Email</h3>
                            <p>info@MAJA-TIX.com</p>
                        </div>
                    </div>

                    <div class="mc-contact-item">
                        <div class="mc-contact-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7l.5 3a2 2 0 0 1-.6 1.8L7.1 10a16 16 0 0 0 6.9 6.9l1.5-1.9a2 2 0 0 1 1.8-.6l3 .5a2 2 0 0 1 1.7 2Z"/></svg>
                        </div>
                        <div class="mc-contact-copy">
                            <h3>Telepon</h3>
                            <p>+62 812-0000-0000</p>
                        </div>
                    </div>

                    <div class="mc-contact-item">
                        <div class="mc-contact-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.7"/></svg>
                        </div>
                        <div class="mc-contact-copy">
                            <h3>Lokasi</h3>
                            <p>Kota Mojokerto, Jawa Timur, Indonesia</p>
                        </div>
                    </div>
                </div>

                <div class="mc-social-box">
                    <h3>Media Sosial</h3>
                    <p>Ikuti kabar kegiatan dan informasi terbaru MAJA-TIX.</p>
                    {{-- Belum memakai tautan dummy (#). Tambahkan URL akun resmi setelah dikonfirmasi. --}}
                    <div class="mc-social-list" aria-label="Saluran media sosial">
                        <span>Instagram</span>
                        <span>Facebook</span>
                        <span>WhatsApp</span>
                    </div>
                </div>
            </section>

            {{-- FORM KONTAK: nama field, metode POST, route, dan CSRF dipertahankan. --}}
            <section class="mc-form-panel" aria-labelledby="mc-form-heading">
                <div class="mc-section-heading mc-form-heading">
                    <span class="mc-heading-icon mc-heading-icon-red" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4 20-7Z"/><path d="M22 2 11 13"/></svg>
                    </span>
                    <div>
                        <h2 id="mc-form-heading">Kirim Pesan</h2>
                        <p>Isi data berikut, lalu jelaskan bantuan yang kamu perlukan.</p>
                    </div>
                </div>

                @if (session('success'))
                    <div class="mc-alert mc-alert-success" role="status">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mc-alert mc-alert-error" role="alert">
                        <strong>Periksa kembali formulirmu:</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('contact.submit') }}" method="POST" class="mc-form">
                    @csrf

                    <div class="mc-field-row">
                        <div class="mc-field">
                            <label for="contact-name">Nama Lengkap <span aria-hidden="true">*</span></label>
                            <input
                                id="contact-name" name="name" type="text"
                                autocomplete="name" placeholder="Nama lengkapmu"
                                value="{{ old('name') }}" required
                                @error('name') aria-invalid="true" @enderror
                            >
                        </div>
                        <div class="mc-field">
                            <label for="contact-email">Alamat Email <span aria-hidden="true">*</span></label>
                            <input
                                id="contact-email" name="email" type="email"
                                autocomplete="email" placeholder="nama@email.com"
                                value="{{ old('email') }}" required
                                @error('email') aria-invalid="true" @enderror
                            >
                        </div>
                    </div>

                    <div class="mc-field-row">
                        <div class="mc-field">
                            <label for="contact-whatsapp">Nomor WhatsApp <span aria-hidden="true">*</span></label>
                            <input
                                id="contact-whatsapp" name="whatsapp" type="tel"
                                autocomplete="tel" inputmode="tel"
                                placeholder="081234567890"
                                pattern="\+?[0-9]{10,15}"
                                title="Masukkan 10–15 angka, boleh diawali +"
                                value="{{ old('whatsapp') }}" required
                                @error('whatsapp') aria-invalid="true" @enderror
                            >
                        </div>
                        <div class="mc-field">
                            <label for="contact-category">Kategori <span aria-hidden="true">*</span></label>
                            <select
                                id="contact-category" name="category" required
                                @error('category') aria-invalid="true" @enderror
                            >
                                <option value="" disabled {{ old('category') ? '' : 'selected' }}>Pilih kategori</option>
                                <option value="feedback" {{ old('category') === 'feedback' ? 'selected' : '' }}>Feedback</option>
                                <option value="reservasi" {{ old('category') === 'reservasi' ? 'selected' : '' }}>Reservasi</option>
                            </select>
                        </div>
                    </div>

                    <div class="mc-field">
                        <label for="contact-subject">Subjek <span aria-hidden="true">*</span></label>
                        <input
                            id="contact-subject" name="subject" type="text"
                            placeholder="Contoh: Pertanyaan tentang reservasi"
                            value="{{ old('subject') }}" required
                            @error('subject') aria-invalid="true" @enderror
                        >
                    </div>

                    <div class="mc-field">
                        <label for="contact-message">Pesan <span aria-hidden="true">*</span></label>
                        <textarea
                            id="contact-message" name="message" rows="5"
                            placeholder="Tuliskan pertanyaan atau masukanmu di sini..."
                            required @error('message') aria-invalid="true" @enderror
                        >{{ old('message') }}</textarea>
                    </div>

                    <div class="mc-form-footer">
                        <p>Pastikan alamat email dan nomor WhatsApp dapat dihubungi.</p>
                        <button type="submit" class="mc-submit">
                            <span>Kirim Pesan</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4 20-7Z"/><path d="M22 2 11 13"/></svg>
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</main>

@include('components.footer')
@endsection
