@extends('layouts.app')

@section('title', 'Login Pengunjung - SI-GORAY')

@section('content')
<main
    id="visitor-login"
    class="visitor-login-page"
    data-next="{{ $next }}"
    data-request-url="{{ route('pengunjung.web-auth.request-otp') }}"
    data-verify-url="{{ route('pengunjung.web-auth.verify-otp') }}"
>

<section class="visitor-login-visual" aria-label="Informasi MAJA-TIX">

    <h1>Selamat Datang di MAJA-TIX</h1>

    <p>
        Sistem Registrasi dan Pemesanan Tiket
        GOR Kota Mojokerto.
    </p>

    <!-- ILUSTRASI GOR -->
    <img
        src="{{ asset('storage/images/Vector-Gor.png') }}"
        alt="Ilustrasi GOR Seni Majapahit"
        class="visitor-login-illustration"
        loading="eager"
    >

</section>


        <section class="visitor-login-form-panel" aria-labelledby="visitor-login-title">
            <div class="visitor-login-content">
                <div class="visitor-login-heading">
                    <h2 id="visitor-login-title">Login Pengunjung</h2>
                    <p>Masukkan email untuk menerima kode OTP. Kode berlaku selama 5 menit.</p>
                </div>

                <form id="visitor-login-form" novalidate>
                    @csrf
                    <div class="visitor-field">
                        <label for="visitor-email">Alamat Email</label>
                        <input id="visitor-email" type="email" autocomplete="email" required maxlength="255" placeholder="nama@email.com">
                    </div>

                    <div id="visitor-otp-section" class="visitor-otp-section" hidden>
                        <div class="visitor-field">
                            <label for="visitor-otp">Kode OTP (6 angka)</label>
                            <input id="visitor-otp" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" placeholder="123456">
                        </div>
                        <p class="visitor-otp-note">
                            Belum menerima kode?
                            <button id="visitor-resend" class="visitor-resend" type="button">Kirim ulang OTP</button>
                            (jeda pengiriman 60 detik).
                        </p>
                    </div>

                    <p id="visitor-message" class="visitor-login-message" role="status" aria-live="polite"></p>
                    <button id="visitor-submit" class="visitor-login-button" type="submit">Kirim Kode OTP</button>
                </form>

                <div class="visitor-login-footer">
                    <p><a href="{{ $next }}" class="visitor-back-link">Kembali ke halaman sebelumnya</a></p>
                </div>
            </div>
        </section>
    </div>
</main>
<script src="{{ asset('js/pengunjung-login.js') }}" defer></script>
@endsection
