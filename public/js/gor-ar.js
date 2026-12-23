
/**
 * ============================================================
 * SI-GORAY / MAJA-TIX
 * GOR 3D & AUGMENTED REALITY
 * ============================================================
 *
 * Mendukung:
 * - Viewer 3D interaktif
 * - Android Scene Viewer
 * - WebXR pada browser kompatibel
 * - Apple AR Quick Look
 * - Panduan deteksi permukaan datar
 * - Reset kamera 3D
 * - Status loading dan error
 *
 * CATATAN:
 * Aktivasi AR menggunakan tombol bawaan model-viewer.
 * Jangan tambahkan event click yang memanggil activateAR().
 * ============================================================
 */

document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    // ========================================================
    // 1. ELEMEN HALAMAN
    // ========================================================

    const viewer = document.getElementById('gor-ar-model');

    const container = document.getElementById('gor-3d-viewer');

    const loading = document.getElementById('gor-ar-loading');

    const status = document.getElementById('gor-ar-status');

    const resetButton = document.getElementById('gor-reset-view');

    const launchButton = document.getElementById('gor-ar-launch');

    const surfaceGuide = document.getElementById(
        'gor-ar-surface-guide'
    );

    // ========================================================
    // 2. VALIDASI ELEMEN
    // ========================================================

    if (!viewer || !container) {
        console.error(
            '[SI-GORAY AR] Elemen model-viewer tidak ditemukan.'
        );

        return;
    }

    // ========================================================
    // 3. KONFIGURASI
    // ========================================================

    const DEFAULT_ORBIT = '35deg 65deg auto';

    const DEFAULT_TARGET = 'auto auto auto';

    const DEFAULT_FOV = 'auto';

    let modelLoaded = false;

    let arState = 'not-presenting';

    // ========================================================
    // 4. HELPER STATUS
    // ========================================================

    function setStatus(message) {
        if (status) {
            status.textContent = message;
        }
    }

    function showLoading(message) {
        if (!loading) return;

        loading.textContent = message;
        loading.hidden = false;
        loading.style.display = 'grid';
    }

    function hideLoading() {
        if (!loading) return;

        loading.hidden = true;
        loading.style.display = 'none';
    }

    // ========================================================
    // 5. PANDUAN PENEMPATAN AR
    // ========================================================

    function updateARState(state) {
        arState = state;

        const sessionStarted = state === 'session-started';

        const objectPlaced = state === 'object-placed';

        container.classList.toggle(
            'is-ar-session',
            sessionStarted
        );

        container.classList.toggle(
            'is-ar-placed',
            objectPlaced
        );

        if (surfaceGuide) {
            surfaceGuide.hidden = !sessionStarted;

            surfaceGuide.setAttribute(
                'aria-hidden',
                String(!sessionStarted)
            );
        }
    }

    // ========================================================
    // 6. STATUS KOMPATIBILITAS
    // ========================================================

    function checkARSupport() {
        const supported = Boolean(viewer.canActivateAR);

        console.info(
            '[SI-GORAY AR] Can activate AR:',
            supported
        );

        console.info(
            '[SI-GORAY AR] Secure context:',
            window.isSecureContext
        );

        console.info(
            '[SI-GORAY AR] Model URL:',
            viewer.getAttribute('src')
        );

        // Tombol yang menggunakan slot="ar-button"
        // akan ditangani oleh model-viewer.
        //
        // Jangan menambahkan listener activateAR()
        // atau memaksa tombol enabled di sini.

        return supported;
    }

    // ========================================================
    // 7. MODEL BERHASIL DIMUAT
    // ========================================================

    viewer.addEventListener('load', () => {
        modelLoaded = true;

        hideLoading();

        console.info(
            '[SI-GORAY AR] Model GLB berhasil dimuat.'
        );

        const supported = checkARSupport();

        if (supported) {
            setStatus(
                'Model GOR siap. Tekan tombol Lihat dalam AR, ' +
                'kemudian arahkan kamera HP ke meja atau lantai.'
            );
        } else {
            setStatus(
                'Model GOR berhasil dimuat. ' +
                'Kamu dapat memutar dan memperbesar model. ' +
                'AR hanya tersedia pada perangkat dan ' +
                'browser yang kompatibel.'
            );
        }
    });

    // ========================================================
    // 8. GAGAL MEMUAT MODEL
    // ========================================================

    viewer.addEventListener('error', (event) => {
        modelLoaded = false;

        console.error(
            '[SI-GORAY AR] Gagal memuat model:',
            event.detail
        );

        showLoading(
            'Model GOR gagal dimuat. ' +
            'Periksa file denah-gor.glb.'
        );

        setStatus(
            'Model 3D tidak dapat ditampilkan. ' +
            'Pastikan /models/denah-gor.glb tersedia ' +
            'dan dapat dibuka dari HP.'
        );
    });

    // ========================================================
    // 9. PERUBAHAN STATUS AR
    // ========================================================

    viewer.addEventListener('ar-status', (event) => {
        const state = event.detail?.status;

        console.info(
            '[SI-GORAY AR] AR status:',
            state
        );

        updateARState(state);

        switch (state) {
            case 'session-started':
                setStatus(
                    'Kamera AR aktif. Arahkan HP ke permukaan ' +
                    'datar yang terang, seperti meja atau lantai. ' +
                    'Gerakkan HP perlahan.'
                );
                break;

            case 'object-placed':
                setStatus(
                    'Miniatur GOR berhasil ditempatkan. ' +
                    'Sekarang kamu dapat melihat bangunan ' +
                    'dari berbagai arah.'
                );
                break;

            case 'failed':
                setStatus(
                    'AR gagal dijalankan. Periksa koneksi HTTPS, ' +
                    'dukungan AR pada perangkat, dan URL model GLB.'
                );
                break;

            case 'not-presenting':
                setStatus(
                    'Mode 3D aktif. Geser untuk memutar model ' +
                    'atau cubit untuk memperbesar.'
                );
                break;

            default:
                break;
        }
    });

    // ========================================================
    // 10. PEMANTAUAN PELACAKAN PERMUKAAN
    // ========================================================

    viewer.addEventListener('ar-tracking', (event) => {
        const tracking = event.detail?.status;

        console.info(
            '[SI-GORAY AR] Tracking status:',
            tracking
        );

        if (tracking === 'not-tracking') {
            setStatus(
                'Pelacakan belum stabil. Pastikan permukaan ' +
                'cukup terang, memiliki tekstur, dan gerakkan ' +
                'HP secara perlahan.'
            );
        }

        if (tracking === 'tracking' &&
            arState === 'session-started') {
            setStatus(
                'Pelacakan aktif. Arahkan kamera ke permukaan ' +
                'datar dan ikuti petunjuk penempatan model.'
            );
        }
    });

    // ========================================================
    // 11. RESET KAMERA 3D
    // ========================================================

    function resetCamera() {
        if (arState === 'session-started' ||
            arState === 'object-placed') {
            setStatus(
                'Keluar dari mode AR terlebih dahulu ' +
                'untuk mereset tampilan 3D.'
            );

            return;
        }

        viewer.cameraOrbit = DEFAULT_ORBIT;

        viewer.cameraTarget = DEFAULT_TARGET;

        viewer.fieldOfView = DEFAULT_FOV;

        if (
            typeof viewer.jumpCameraToGoal === 'function'
        ) {
            viewer.jumpCameraToGoal();
        }

        setStatus(
            'Tampilan 3D berhasil diatur ulang.'
        );
    }

    if (resetButton) {
        resetButton.addEventListener(
            'click',
            resetCamera
        );
    }

    // ========================================================
    // 12. INFORMASI TOMBOL AR
    // ========================================================

    if (launchButton) {
        launchButton.setAttribute(
            'aria-label',
            'Buka model GOR dalam Augmented Reality'
        );
    }

    // ========================================================
    // 13. PEMERIKSAAN URL MODEL
    // ========================================================

    function checkModelURL() {
        const modelURL = viewer.getAttribute('src');

        if (!modelURL) {
            setStatus(
                'URL model GLB belum dikonfigurasi.'
            );

            console.error(
                '[SI-GORAY AR] Atribut src kosong.'
            );

            return false;
        }

        try {
            const resolvedURL = new URL(
                modelURL,
                window.location.href
            );

            console.info(
                '[SI-GORAY AR] Resolved GLB URL:',
                resolvedURL.href
            );

            if (
                window.location.protocol === 'https:' &&
                resolvedURL.protocol !== 'https:'
            ) {
                console.warn(
                    '[SI-GORAY AR] Model GLB tidak menggunakan HTTPS.'
                );
            }

            return true;
        } catch (error) {
            console.error(
                '[SI-GORAY AR] URL model tidak valid:',
                error
            );

            return false;
        }
    }

    // ========================================================
    // 14. STATUS KONEKSI
    // ========================================================

    window.addEventListener('offline', () => {
        if (!modelLoaded) {
            setStatus(
                'Koneksi terputus. Model 3D belum selesai dimuat.'
            );
        }
    });

    window.addEventListener('online', () => {
        if (!modelLoaded) {
            setStatus(
                'Koneksi tersedia kembali. ' +
                'Silakan muat ulang halaman jika diperlukan.'
            );
        }
    });

    // ========================================================
    // 15. INISIALISASI
    // ========================================================

    updateARState('not-presenting');

    checkModelURL();

    showLoading('Memuat model 3D GOR...');

    // Periksa library yang berasal dari CDN.
    // Tidak mengaktifkan AR secara otomatis.

    const libraryTimeout = window.setTimeout(() => {
        if (!customElements.get('model-viewer')) {
            showLoading(
                'Library model-viewer belum berhasil dimuat. ' +
                'Periksa koneksi internet.'
            );

            setStatus(
                'Library 3D belum tersedia. ' +
                'Periksa koneksi internet atau CDN.'
            );
        }
    }, 10000);

    customElements.whenDefined('model-viewer')
        .then(() => {
            window.clearTimeout(libraryTimeout);

            console.info(
                '[SI-GORAY AR] Library model-viewer siap.'
            );

            // Biarkan load event memperbarui status
            // setelah file GLB selesai dimuat.
        })
        .catch((error) => {
            window.clearTimeout(libraryTimeout);

            console.error(
                '[SI-GORAY AR] Inisialisasi gagal:',
                error
            );
        });
});

