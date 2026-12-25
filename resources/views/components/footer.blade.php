<!-- SEKSYEN TEMPAHAN (RESERVASI) -->
<section class="reservation-section">
    <div class="reservation-container">
        <div class="reservation-content">
            <h2>Ingin Reservasi GOR Seni Majapahit ?</h2>
            <p>Cocok untuk turnament, pameran, konser atau acara besar anda. Hubungi kami untuk lebih lanjut.</p>
            <a href="/contact" class="btn-hubungi">Hubungi Kami</a>
        </div>
        <div class="reservation-image">
            <!-- Ganti dengan nama fail vektor ilustrasi anda -->
            <img src="{{ asset('storage/images/VECTOR-1.png') }}" alt="Ilustrasi Reservasi">
        </div>
    </div>
</section>

<!-- (FOOTER) -->
<footer class="footer-section">
    <div class="footer-container">
        <!-- Kolum 1: Logo & Info -->
        <div class="footer-col">
            <img src="{{ asset('storage/images/Logo-Maja-tix.png') }}" alt="MAJA-TIX Logo" class="footer-logo">
            <p class="footer-text">Sistem Informasi E-Ticket<br>GOR Seni Majapahit</p>
            <div class="social-icons">
                <a href="#" class="sosmed-link" aria-label="Facebook">
                    <i class="fi fi-brands-facebook"></i>
                </a>
                <a href="#" class="sosmed-link" aria-label="YouTube">
                    <i class="fi fi-brands-youtube"></i>
                </a>
                <a href="#" class="sosmed-link" aria-label="Instagram">
                    <i class="fi fi-brands-instagram"></i>
                </a>
            </div>
        </div>

      
<!-- Kolom 2: Kontak -->
<div class="footer-col">
    <h3>Kontak Kami</h3>

    <ul class="contact-list">
        <li>
            <i class="bi bi-envelope-fill"></i>
            <span>Email: majatix@gmail.com</span>
        </li>

        <li>
            <i class="bi bi-telephone-fill"></i>
            <span>Telephone: (0321) 08xxxxxx</span>
        </li>

        <li>
            <i class="bi bi-whatsapp"></i>
            <span>WhatsApp: 08xxxxxx</span>
        </li>
    </ul>
</div>


        <!-- Kolum 3: Alamat -->
        <div class="footer-col">
            <h3>Alamat Kami</h3>
            <p>Jl. Gajah Mada No.149,<br>Mergelo, Balongsari, Kec.<br>Magersari, Kota Mojokerto,<br>Jawa Timur 61314</p>
        </div>

            <!-- KOLOM 4: GOOGLE MAPS -->
            <div class="footer-col map-col">
                <h3>Lokasi GOR Seni Majapahit</h3>

                <div class="map-wrapper">
                    <iframe
                        src="https://maps.google.com/maps?q=-7.4711254,112.4398327&z=18&output=embed"
                        width="100%"
                        height="220"
                        style="border: 0;"
                        allowfullscreen
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        title="Lokasi GOR A. Yani Mojokerto">
                    </iframe>
                </div>

                <a
                    href="https://maps.app.goo.gl/oQz6vdyLz3duyock8"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="map-direction">
                    <span class="material-symbols-rounded">location_on</span>
                    Lihat Petunjuk Arah
                </a>
            </div>

        </div>

        <div class="footer-partners" aria-label="Institusi Kolaborasi">
            <div class="footer-partners-list">
                <a
                    href="https://diskominfo.mojokertokota.go.id/beranda"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="footer-partner-item"
                    title="Kunjungi Dinas Komunikasi dan Informatika Kota Mojokerto"
                    aria-label="Kunjungi website Dinas Komunikasi dan Informatika Kota Mojokerto">
                    <img
                        src="{{ asset('images/logo-diskominfo-mojokerto.png') }}"
                        alt="Logo Diskominfo Kota Mojokerto"
                        class="footer-partner-full-logo"
                        loading="lazy">
                </a>

                <span class="footer-partners-divider" aria-hidden="true"></span>

                <a
                    href="https://yudharta.ac.id/"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="footer-partner-item"
                    title="Kunjungi Universitas Yudharta Pasuruan"
                    aria-label="Kunjungi website Universitas Yudharta Pasuruan">
                    <img
                        src="{{ asset('images/logo-yudharta.png') }}"
                        alt="Logo Universitas Yudharta Pasuruan"
                        class="footer-partner-circle-logo"
                        loading="lazy">
                    <div class="footer-partner-text">
                        <strong>UNIVERSITAS YUDHARTA</strong>
                        <span>PASURUAN</span>
                    </div>
                </a>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; 2026 MAJA-TIX &middot; majatix.go.id &middot; Kolaborasi Diskominfo Kota Mojokerto &amp; Universitas Yudharta Pasuruan</p>
        </div>
</footer>