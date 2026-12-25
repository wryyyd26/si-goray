/**
 * ============================================================
 * SI-GORAY / MAJA-TIX
 * GOR 3D & AUGMENTED REALITY (ANDROID + iOS + DESKTOP)
 * ============================================================
 *
 * Mendukung:
 * - Viewer 3D interaktif + progress bar pemuatan model GLB
 * - Android Google Scene Viewer (prioritas utama di Android)
 * - Android/Desktop WebXR pada browser kompatibel
 * - Apple AR Quick Look pada iPhone/iPad Safari
 * - Mode Kamera AR Fallback (live rear camera overlay) untuk
 *   HP Android tanpa ARCore atau browser non-AR
 * - Sudut pandang cepat, toggle auto-rotate, reset, & fullscreen
 * - Diagnostik perangkat cerdas (HTTPS, In-App Browser, Android/iOS)
 * ============================================================
 */

document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    // ========================================================
    // 1. ELEMEN HALAMAN
    // ========================================================

    const viewer =
        document.getElementById('gor-model') ||
        document.getElementById('gor-ar-model');
    const container = document.getElementById('gor-3d-viewer');
    const loading = document.getElementById('gor-ar-loading');
    const loadingText = document.getElementById('gor-ar-loading-text');
    const progressFill = document.getElementById('gor-ar-progress-fill');
    const progressPercent = document.getElementById('gor-ar-progress-percent');
    const status = document.getElementById('gor-ar-status');
    const compatNote = document.getElementById('gor-ar-compat-note');

    const resetButton = document.getElementById('gor-reset-view');
    const rotateButton = document.getElementById('gor-toggle-rotate');
    const cameraModeButton = document.getElementById('gor-camera-mode-btn');
    const cameraFallbackBtn = document.getElementById('gor-camera-ar-fallback');
    const cameraCloseBtn = document.getElementById('gor-camera-close');
    const cameraVideo = document.getElementById('gor-camera-video');
    const fullscreenButton = document.getElementById('gor-fullscreen-btn');
    const launchButton = document.getElementById('gor-ar-launch');
    const surfaceGuide = document.getElementById('gor-ar-surface-guide');
    const presetButtons = document.querySelectorAll('[data-camera-preset]');

    if (!viewer || !container) {
        console.error('[MAJA-TIX AR] Elemen model-viewer tidak ditemukan.');
        return;
    }

    // ========================================================
    // 2. DETEKSI PERANGKAT & KONFIGURASI
    // ========================================================

    const ua = navigator.userAgent || '';
    const isAndroid = /Android/i.test(ua);
    const isIOS =
        /iPhone|iPad|iPod/i.test(ua) ||
        (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const isMobile = isAndroid || isIOS || /Mobile/i.test(ua);
    const isInAppBrowser =
        /FBAN|FBAV|Instagram|Line\/|MicroMessenger|WhatsApp|TikTok|BytedanceWebview|wv\)/i.test(ua);
    const isChromeAndroid = isAndroid && /Chrome\/\d+/i.test(ua) && !/EdgA|OPR|SamsungBrowser/i.test(ua);
    const isSecure = Boolean(window.isSecureContext);
    const isLocalHost = /^(localhost|127\.0\.0\.1|192\.168\.|10\.|172\.(1[6-9]|2\d|3[01])\.)/i.test(
        window.location.hostname
    );

    const CAMERA_PRESETS = {
        isometric: { orbit: '35deg 65deg auto', target: 'auto auto auto', fov: 'auto' },
        top: { orbit: '0deg 8deg auto', target: 'auto auto auto', fov: 'auto' },
        front: { orbit: '0deg 78deg auto', target: 'auto auto auto', fov: 'auto' },
    };

    let modelLoaded = false;
    let arState = 'not-presenting';
    let autoRotateEnabled = true;
    let cameraStream = null;
    let isCameraArActive = false;

    // ========================================================
    // 3. HELPER UI & STATUS
    // ========================================================

    function setStatus(message, tone = 'info') {
        if (!status) return;
        status.textContent = message;
        status.classList.remove('is-success', 'is-warning', 'is-error');
        if (tone !== 'info') {
            status.classList.add(`is-${tone}`);
        }
    }

    function setCompatNote(message, tone = 'warning') {
        if (!compatNote) return;
        if (!message) {
            compatNote.hidden = true;
            compatNote.textContent = '';
            return;
        }
        compatNote.textContent = message;
        compatNote.className = `gor-ar-compat-note is-${tone}`;
        compatNote.hidden = false;
    }

    function updateProgress(ratio) {
        const pct = Math.min(100, Math.max(0, Math.round((ratio || 0) * 100)));
        if (progressFill) progressFill.style.width = `${pct}%`;
        if (progressPercent) progressPercent.textContent = `${pct}%`;
        if (loadingText) {
            loadingText.textContent =
                pct >= 99
                    ? 'Menyiapkan tampilan 3D GOR...'
                    : `Memuat model 3D GOR (${pct}%)...`;
        }
    }

    function showLoading(message) {
        if (!loading) return;
        if (loadingText) loadingText.textContent = message;
        loading.hidden = false;
        loading.style.display = 'grid';
    }

    function hideLoading() {
        if (!loading) return;
        loading.hidden = true;
        loading.style.display = 'none';
    }

    function updateARState(state) {
        arState = state;
        const sessionStarted = state === 'session-started';
        const objectPlaced = state === 'object-placed';

        container.classList.toggle('is-ar-session', sessionStarted);
        container.classList.toggle('is-ar-placed', objectPlaced);

        if (surfaceGuide) {
            surfaceGuide.hidden = !sessionStarted;
            surfaceGuide.setAttribute('aria-hidden', String(!sessionStarted));
        }
    }

    // ========================================================
    // 4. CEK KOMPATIBILITAS AR (ANDROID + iOS + FALLBACK)
    // ========================================================

    function syncArLaunchControls() {
        const nativeArSupported = Boolean(viewer.canActivateAR);

        // Jika di Android / HP tetapi native AR tidak aktif (mis. tanpa ARCore, WebView,
        // atau browser non-Chrome), tampilkan tombol merah "Buka Kamera AR" fallback!
        const shouldShowCameraFallback = isMobile && !nativeArSupported && !isCameraArActive;

        if (cameraFallbackBtn) {
            cameraFallbackBtn.hidden = !shouldShowCameraFallback;
        }

        // Diagnostik ramah pengguna sesuai kondisi perangkat
        if (isInAppBrowser) {
            setCompatNote(
                'Kamu membuka halaman ini dari browser dalam aplikasi (seperti WhatsApp/Instagram). ' +
                    'Untuk pengalaman AR penuh, klik menu pojok kanan atas lalu pilih "Buka di Chrome" (Android) atau "Buka di Safari" (iPhone).',
                'warning'
            );
        } else if (!isSecure) {
            setCompatNote(
                'Halaman ini diakses melalui HTTP biasa. Kamera AR dan Google Scene Viewer membutuhkan alamat HTTPS yang aktif agar berjalan di Android maupun iPhone.',
                'warning'
            );
        } else if (isAndroid && isLocalHost) {
            setCompatNote(
                'Di Android, Google Scene Viewer hanya dapat mengunduh model 3D dari domain HTTPS publik (bukan IP lokal). ' +
                    'Gunakan "Mode Kamera AR" untuk pratinjau langsung di jaringan lokal.',
                'info'
            );
        } else if (isAndroid && !nativeArSupported) {
            setCompatNote(
                isChromeAndroid
                    ? 'Perangkat Android ini belum mendeteksi Google Play Services for AR (ARCore). ' +
                          'Kamu tetap bisa memakai "Buka Kamera AR" untuk menampilkan miniatur GOR langsung di atas kamera HP.'
                    : 'Untuk dukungan AR penuh di Android, gunakan browser Google Chrome. Kamu juga bisa langsung memakai "Buka Kamera AR" di browser ini.',
                'info'
            );
        } else if (isIOS && !nativeArSupported) {
            setCompatNote(
                'Pada iPhone/iPad, gunakan browser Safari agar fitur Apple AR Quick Look dapat dibuka langsung.',
                'info'
            );
        } else {
            setCompatNote('');
        }

        return nativeArSupported;
    }

    // ========================================================
    // 5. MODE KAMERA AR FALLBACK (BEKERJA DI SEMUA HP ANDROID/iOS)
    // ========================================================

    async function startCameraAr() {
        if (isCameraArActive) return;

        if (!isSecure || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setStatus(
                'Akses kamera memerlukan koneksi HTTPS dan browser modern (Chrome Android / Safari iPhone).',
                'warning'
            );
            return;
        }

        try {
            setStatus('Meminta izin kamera belakang untuk Mode Kamera AR...', 'info');

            let stream;
            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: { ideal: 'environment' },
                        width: { ideal: 1280 },
                        height: { ideal: 720 },
                    },
                    audio: false,
                });
            } catch (_) {
                // Fallback jika perangkat hanya memiliki kamera depan (mis. laptop)
                stream = await navigator.mediaDevices.getUserMedia({
                    video: true,
                    audio: false,
                });
            }

            cameraStream = stream;
            isCameraArActive = true;

            if (cameraVideo) {
                cameraVideo.srcObject = stream;
                cameraVideo.hidden = false;
                await cameraVideo.play().catch(() => {});
            }

            container.classList.add('is-camera-ar');
            if (cameraCloseBtn) cameraCloseBtn.hidden = false;
            if (cameraFallbackBtn) cameraFallbackBtn.hidden = true;

            // Matikan auto-rotate sementara agar user bebas mengatur posisi miniatur di kamera
            viewer.removeAttribute('auto-rotate');
            syncRotateButton(false);

            updateCameraButtonLabel(true);
            setStatus(
                'Mode Kamera AR aktif! Geser 1 jari untuk memutar dan cubit 2 jari untuk memperbesar/memperkecil miniatur GOR di atas kamera.',
                'success'
            );
        } catch (err) {
            console.warn('[MAJA-TIX AR] Gagal membuka kamera:', err);
            const denied = err && (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError');
            setStatus(
                denied
                    ? 'Izin kamera ditolak. Aktifkan izin kamera pada pengaturan browser untuk menggunakan Mode Kamera AR.'
                    : 'Kamera tidak tersedia pada perangkat ini. Kamu tetap dapat menjelajahi model 3D interaktif.',
                'warning'
            );
        }
    }

    function stopCameraAr() {
        if (cameraStream) {
            cameraStream.getTracks().forEach((track) => track.stop());
            cameraStream = null;
        }

        if (cameraVideo) {
            cameraVideo.pause();
            cameraVideo.srcObject = null;
            cameraVideo.hidden = true;
        }

        isCameraArActive = false;
        container.classList.remove('is-camera-ar');
        if (cameraCloseBtn) cameraCloseBtn.hidden = true;

        updateCameraButtonLabel(false);
        syncArLaunchControls();

        if (modelLoaded) {
            setStatus('Mode 3D aktif. Geser untuk memutar model atau cubit untuk memperbesar.');
        }
    }

    function updateCameraButtonLabel(active) {
        if (!cameraModeButton) return;
        cameraModeButton.classList.toggle('is-active', active);
        const label = cameraModeButton.querySelector('[data-camera-label]');
        if (label) {
            label.textContent = active ? 'Tutup Kamera AR' : 'Mode Kamera AR';
        }
    }

    // ========================================================
    // 6. KONTROL KAMERA 3D, AUTO-ROTATE, & FULLSCREEN
    // ========================================================

    function syncRotateButton(enabled) {
        autoRotateEnabled = enabled;
        if (!rotateButton) return;
        rotateButton.classList.toggle('is-active', enabled);
        rotateButton.setAttribute('aria-pressed', String(enabled));
        const label = rotateButton.querySelector('[data-rotate-label]');
        if (label) {
            label.textContent = enabled ? 'Putar Otomatis' : 'Putaran Dijeda';
        }
    }

    function applyCameraPreset(presetName) {
        const preset = CAMERA_PRESETS[presetName] || CAMERA_PRESETS.isometric;
        viewer.cameraOrbit = preset.orbit;
        viewer.cameraTarget = preset.target;
        viewer.fieldOfView = preset.fov;

        if (typeof viewer.jumpCameraToGoal === 'function') {
            viewer.jumpCameraToGoal();
        }

        presetButtons.forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.cameraPreset === presetName);
        });
    }

    function resetCamera() {
        if (arState === 'session-started' || arState === 'object-placed') {
            setStatus('Keluar dari mode AR terlebih dahulu untuk mereset tampilan 3D.', 'info');
            return;
        }

        applyCameraPreset('isometric');
        setStatus('Tampilan 3D berhasil diatur ulang.');
    }

    function isNativeFullscreen() {
        return Boolean(document.fullscreenElement || document.webkitFullscreenElement);
    }

    function updateFullscreenButton() {
        if (!fullscreenButton) return;
        const active = isNativeFullscreen() || container.classList.contains('is-pseudo-fullscreen');
        fullscreenButton.classList.toggle('is-active', active);
        const label = fullscreenButton.querySelector('[data-fullscreen-label]');
        if (label) {
            label.textContent = active ? 'Keluar Layar Penuh' : 'Layar Penuh';
        }
    }

    async function toggleFullscreen() {
        if (isNativeFullscreen()) {
            const exitFn = document.exitFullscreen || document.webkitExitFullscreen;
            if (exitFn) await exitFn.call(document).catch(() => {});
            updateFullscreenButton();
            return;
        }

        if (container.classList.contains('is-pseudo-fullscreen')) {
            container.classList.remove('is-pseudo-fullscreen');
            document.body.style.overflow = '';
            updateFullscreenButton();
            return;
        }

        const requestFn = container.requestFullscreen || container.webkitRequestFullscreen;
        if (requestFn) {
            try {
                await requestFn.call(container);
                updateFullscreenButton();
                return;
            } catch (_) {
                // Fallback ke CSS fullscreen (terutama iOS Safari)
            }
        }

        container.classList.add('is-pseudo-fullscreen');
        document.body.style.overflow = 'hidden';
        updateFullscreenButton();
    }

    // ========================================================
    // 7. EVENT MODEL-VIEWER
    // ========================================================

    viewer.addEventListener('progress', (event) => {
        const total = event.detail?.totalProgress ?? 0;
        updateProgress(total);
        if (total >= 1 && modelLoaded) {
            hideLoading();
        }
    });

    function handleModelLoaded() {
        modelLoaded = true;
        updateProgress(1);
        hideLoading();

        const supported = syncArLaunchControls();

        if (supported) {
            setStatus(
                'Model 3D GOR siap! Tekan "Lihat dalam AR" untuk meletakkan miniatur GOR di lantai atau meja.',
                'success'
            );
        } else if (isMobile) {
            setStatus(
                'Model 3D GOR siap! Tekan "Buka Kamera AR" untuk melihat miniatur GOR langsung di atas kamera HP, atau geser untuk memutar model 3D.',
                'success'
            );
        } else {
            setStatus(
                'Model 3D GOR siap! Geser dengan mouse untuk memutar, scroll untuk memperbesar, atau buka halaman ini di HP Android/iPhone untuk mode AR.',
                'success'
            );
        }
    }

    viewer.addEventListener('load', handleModelLoaded);

    viewer.addEventListener('error', (event) => {
        modelLoaded = false;
        console.error('[MAJA-TIX AR] Gagal memuat model:', event.detail);

        showLoading('Model 3D GOR gagal dimuat. Periksa koneksi internet lalu muat ulang halaman.');
        setStatus(
            'Model 3D tidak dapat ditampilkan. Pastikan file /models/denah-gor.glb tersedia dan koneksi stabil.',
            'error'
        );
    });

    viewer.addEventListener('ar-status', (event) => {
        const state = event.detail?.status || 'not-presenting';
        updateARState(state);

        switch (state) {
            case 'session-started':
                setStatus(
                    'Kamera AR aktif. Arahkan HP ke permukaan datar yang cukup terang lalu gerakkan perlahan.',
                    'info'
                );
                break;
            case 'object-placed':
                setStatus(
                    'Miniatur GOR berhasil ditempatkan! Kamu dapat berjalan mengelilingi atau mencubit 2 jari untuk mengubah ukuran.',
                    'success'
                );
                break;
            case 'failed':
                setStatus(
                    'Mode AR bawaan gagal dimulai. Coba gunakan tombol "Mode Kamera AR" di bawah sebagai alternatif.',
                    'warning'
                );
                if (cameraFallbackBtn) cameraFallbackBtn.hidden = false;
                break;
            case 'not-presenting':
                if (modelLoaded && !isCameraArActive) {
                    setStatus('Mode 3D aktif. Geser untuk memutar model atau cubit untuk memperbesar.');
                }
                break;
            default:
                break;
        }
    });

    viewer.addEventListener('ar-tracking', (event) => {
        const tracking = event.detail?.status;

        if (tracking === 'not-tracking') {
            setStatus(
                'Pelacakan permukaan belum stabil. Pastikan cahaya cukup terang dan arahkan kamera ke permukaan bertekstur.',
                'warning'
            );
        } else if (tracking === 'tracking' && arState === 'session-started') {
            setStatus(
                'Permukaan terdeteksi. Ketuk layar atau ikuti petunjuk untuk menempatkan miniatur GOR.',
                'success'
            );
        }
    });

    // ========================================================
    // 8. EVENT TOMBOL KONTROL
    // ========================================================

    if (resetButton) {
        resetButton.addEventListener('click', resetCamera);
    }

    if (rotateButton) {
        rotateButton.addEventListener('click', () => {
            const next = !autoRotateEnabled;
            if (next) {
                viewer.setAttribute('auto-rotate', '');
            } else {
                viewer.removeAttribute('auto-rotate');
            }
            syncRotateButton(next);
        });
    }

    if (cameraModeButton) {
        cameraModeButton.addEventListener('click', () => {
            if (isCameraArActive) stopCameraAr();
            else startCameraAr();
        });
    }

    if (cameraFallbackBtn) {
        cameraFallbackBtn.addEventListener('click', startCameraAr);
    }

    if (cameraCloseBtn) {
        cameraCloseBtn.addEventListener('click', stopCameraAr);
    }

    if (fullscreenButton) {
        fullscreenButton.addEventListener('click', toggleFullscreen);
    }

    presetButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            applyCameraPreset(btn.dataset.cameraPreset);
        });
    });

    document.addEventListener('fullscreenchange', updateFullscreenButton);
    document.addEventListener('webkitfullscreenchange', updateFullscreenButton);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && container.classList.contains('is-pseudo-fullscreen')) {
            container.classList.remove('is-pseudo-fullscreen');
            document.body.style.overflow = '';
            updateFullscreenButton();
        }
    });

    // Pastikan kamera berhenti jika halaman ditinggalkan
    window.addEventListener('pagehide', stopCameraAr);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && isCameraArActive) {
            stopCameraAr();
        }
    });

    if (launchButton) {
        launchButton.setAttribute('aria-label', 'Buka miniatur GOR dalam Augmented Reality');
    }

    // ========================================================
    // 9. STATUS KONEKSI & INISIALISASI
    // ========================================================

    window.addEventListener('offline', () => {
        if (!modelLoaded) {
            setStatus('Koneksi terputus sebelum model 3D selesai dimuat.', 'warning');
        }
    });

    window.addEventListener('online', () => {
        if (!modelLoaded) {
            setStatus('Koneksi kembali tersedia. Muat ulang halaman jika model belum tampil.', 'info');
        }
    });

    updateARState('not-presenting');
    showLoading('Memuat model 3D GOR...');

    const libraryTimeout = window.setTimeout(() => {
        if (!customElements.get('model-viewer')) {
            showLoading('Library 3D belum berhasil dimuat. Periksa koneksi internet lalu muat ulang.');
            setStatus('Library model-viewer gagal dimuat dari CDN.', 'error');
        }
    }, 12000);

    customElements
        .whenDefined('model-viewer')
        .then(() => {
            window.clearTimeout(libraryTimeout);

            // Tangani kasus race condition: jika GLB sudah selesai dimuat sebelum listener terpasang
            if (viewer.loaded) {
                handleModelLoaded();
            } else {
                // Tetap tampilkan diagnostik awal selama proses unduhan
                syncArLaunchControls();
            }
        })
        .catch((error) => {
            window.clearTimeout(libraryTimeout);
            console.error('[MAJA-TIX AR] Inisialisasi model-viewer gagal:', error);
            setStatus('Gagal menginisialisasi viewer 3D.', 'error');
        });
});
