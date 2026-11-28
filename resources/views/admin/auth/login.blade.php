<!DOCTYPE html>
<html lang="id">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Admin MAJA-TIX</title>

        {{-- Favicon --}}
        <link rel="icon" href="{{ asset('images/Logo-Si-goray.png') }}" type="image/png">

        {{-- Google Font & Material Symbols (sama dengan layout admin) --}}
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet"
            href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,400,0,0">

        @vite(['resources/css/auth.css'])
    </head>

    @php
        /*
        |--------------------------------------------------------------------------
        | ASET ILUSTRASI LOGIN
        |--------------------------------------------------------------------------
        | Letakkan file gambar di folder: public/images/login/
        | Jika file belum ada, bagian tersebut otomatis tidak ditampilkan
        | (diganti ilustrasi SVG bawaan), sehingga tidak muncul gambar rusak.
        */
        $loginAsset = function (string $file) {
            return file_exists(public_path('images/login/' . $file)) ? asset('images/login/' . $file) : null;
        };

        $scene = [
            'ilustrasi' => $loginAsset('ilustrasi-candi.png'),
            'tiket' => $loginAsset('tiket.png'),
        ];

        // Form tetap aman dirender walau route autentikasi belum dibuat backend.
        $loginAction = Route::has('admin.login.submit') ? route('admin.login.submit') : '#';
    @endphp

    <body class="auth-body">

        {{-- =====================================================
            DEKORASI LATAR (tiket, garis putus-putus, lingkaran)
        ====================================================== --}}
        <div class="auth-decor" aria-hidden="true">
            {{-- Garis lengkung putus-putus kanan atas --}}
            <svg class="auth-dashed auth-dashed-top" viewBox="0 0 300 200" fill="none">
                <path d="M10 190 C 40 90, 150 40, 290 10" />
            </svg>

            {{-- Tiket dekoratif --}}
            @foreach (['auth-ticket-top', 'auth-ticket-mid'] as $ticketClass)
                @if ($scene['tiket'])
                    <img src="{{ $scene['tiket'] }}" alt="" class="auth-ticket {{ $ticketClass }}">
                @else
                    <svg class="auth-ticket {{ $ticketClass }}" viewBox="0 0 120 70">
                        <path
                            d="M10 0h100a10 10 0 0 1 10 10v15a10 10 0 0 0 0 20v15a10 10 0 0 1-10 10H10A10 10 0 0 1 0 60V45a10 10 0 0 0 0-20V10A10 10 0 0 1 10 0z"
                            fill="currentColor" />
                        <line x1="82" y1="10" x2="82" y2="60" stroke="#ffffff" stroke-width="2.5"
                            stroke-dasharray="5 5" stroke-linecap="round" />
                    </svg>
                @endif
            @endforeach

            {{-- Lingkaran lembut kanan bawah --}}
            <span class="auth-circle"></span>
        </div>

        <main class="auth-wrapper">

            {{-- =====================================================
                KOLOM KIRI: BRANDING & ILUSTRASI
            ====================================================== --}}
            <section class="auth-hero">
                <div class="auth-hero-text">
                    <img src="{{ asset('images/Logo-Maja-tix.png') }}" alt="Logo MAJA-TIX" class="auth-logo">

                    <h1>Kelola Tiket GOR <br class="auth-br">Lebih Mudah</h1>
                    <p>Akses administrasi tiket MAJA-TIX dalam satu panel terpadu.</p>
                </div>

                {{-- Ilustrasi utuh kiri bawah --}}
                @if ($scene['ilustrasi'])
                    <div class="auth-scene" aria-hidden="true">
                        <img src="{{ $scene['ilustrasi'] }}" alt="" class="scene-illustration">
                    </div>
                @endif
            </section>

            {{-- =====================================================
                KOLOM KANAN: KARTU FORM LOGIN
            ====================================================== --}}
            <section class="auth-card" aria-labelledby="authTitle">
                {{-- Garis putus-putus menyatu ke sisi kiri kartu login --}}
                <svg class="auth-dashed auth-dashed-card" viewBox="0 0 180 180" fill="none" aria-hidden="true">
                    <path d="M180 6 C 100 24, 42 84, 8 176" />
                </svg>

                <h2 id="authTitle">Selamat datang</h2>
                <p class="auth-card-subtitle">Masuk ke panel admin MAJA-TIX.</p>

                {{-- Pesan error validasi / login gagal --}}
                @if (isset($errors) && $errors->any())
                    <div class="auth-alert" role="alert">
                        <span class="material-symbols-rounded">error</span>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ $loginAction }}" class="auth-form" novalidate>
                    @csrf

                    {{-- Username / Email --}}
                    <div class="auth-field">
                        <label for="username">Username atau Email</label>
                        <input id="username" name="username" type="text" value="{{ old('username') }}"
                            class="auth-input" autocomplete="username" maxlength="100" required autofocus>
                    </div>

                    {{-- Password + tombol lihat --}}
                    <div class="auth-field">
                        <label for="password">Password</label>
                        <div class="auth-password">
                            <input id="password" name="password" type="password" class="auth-input"
                                autocomplete="current-password" required>
                            <button type="button" class="auth-eye" id="togglePassword" aria-label="Tampilkan password"
                                aria-controls="password" aria-pressed="false">
                                <span class="material-symbols-rounded">visibility</span>
                            </button>
                        </div>
                    </div>

                    {{-- Ingat saya --}}
                    <div class="auth-options">
                        <label class="auth-remember">
                            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                            <span>Ingat saya</span>
                        </label>
                    </div>

                    <button type="submit" class="auth-submit">Masuk ke Dashboard</button>
                </form>
            </section>
        </main>

        {{-- Toggle tampilkan / sembunyikan password --}}
        <script>
            (function() {
                const btn = document.getElementById('togglePassword');
                const input = document.getElementById('password');
                if (!btn || !input) return;

                btn.addEventListener('click', function() {
                    const show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    btn.setAttribute('aria-pressed', String(show));
                    btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
                    btn.querySelector('span').textContent = show ? 'visibility_off' : 'visibility';
                });
            })();
        </script>
    </body>

</html>