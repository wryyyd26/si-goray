@extends('layouts.admin')

@section('title', 'Atur Event')

@section('content')
    @php
        $selectedWargaMode = old('warga_tariff_mode', $event['warga_tariff_mode'] ?? 'free');
        $wargaTariffValue = old('warga_tariff', ($event['warga_tariff'] ?? 0) > 0 ? $event['warga_tariff'] : '');
    @endphp

    <div class="event-page">
        <div class="event-page-header">
            <div>
                <span class="event-eyebrow">MANAJEMEN EVENT</span>
                <h1>Atur Event</h1>
                <p>Perbarui informasi, poster, jadwal, dan tarif event.</p>
            </div>
            <a href="{{ route('admin.events.index') }}" class="event-btn event-btn-secondary">
                <span class="material-symbols-rounded">
                    arrow_back
                </span>
                Kembali
            </a>
        </div>

        <form action="{{ route('admin.events.update', $event['id']) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="event-form-layout">
                <section class="event-form-card">
                    <div class="event-form-heading">
                        <span class="material-symbols-rounded">edit_calendar</span>
                        <div>
                            <h2>Informasi Event</h2>
                            <p>Perbarui informasi utama dan poster event.</p>
                        </div>
                    </div>

                    <div class="event-form-body">
                        <div class="event-form-field">
                            <label for="name">Nama Event <span>*</span></label>
                            <input id="name" name="name" type="text" value="{{ old('name', $event['name']) }}"
                                maxlength="150" required>
                            @error('name')
                                <small class="event-field-error">{{ $message }}</small>
                            @enderror
                        </div>

                        {{-- Kategori Event --}}
                        <div class="event-form-field">
                            <label for="category">Kategori Event <span>*</span></label>

                            <select id="category" name="category" required>
                                <option value="">Pilih Kategori Event</option>

                                @foreach ([
            'sport' => 'Sport',
            'seni' => 'Seni',
            'hiburan' => 'Hiburan',
            'event' => 'Event',
        ] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('category', $event['category'] ?? '') === $value)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>

                            @error('category')
                                <small class="event-field-error">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="event-form-field">
                            <label for="description">Deskripsi Event</label>
                            <textarea id="description" name="description" rows="4" maxlength="2000">{{ old('description', $event['description']) }}</textarea>
                            @error('description')
                                <small class="event-field-error">{{ $message }}</small>
                            @enderror
                        </div>

                        @if (!empty($event['poster']))
                            <div class="event-current-poster">
                                <span>Poster saat ini</span>
                                <img src="{{ asset('storage/' . $event['poster']) }}" alt="Poster {{ $event['name'] }}">
                            </div>
                        @endif

                        <div class="event-form-field">
                            <label for="poster">Ganti Poster (Opsional)</label>
                            <input id="poster" name="poster" type="file"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                            <small>Biarkan kosong jika poster tidak ingin diganti. Maksimal 2 MB.</small>
                            @error('poster')
                                <small class="event-field-error">{{ $message }}</small>
                            @enderror
                        </div>
                    </div>
                </section>

                <section class="event-form-card">
                    <div class="event-form-heading">
                        <span class="material-symbols-rounded">schedule</span>
                        <div>
                            <h2>Jadwal dan Tarif</h2>
                            <p>Atur tanggal, waktu, kuota, dan tarif untuk Non-Warga maupun Warga Kota.</p>
                        </div>
                    </div>

                    <div class="event-form-body">
                        <div class="event-form-field">
                            <label for="date">Tanggal Event <span>*</span></label>
                            <input id="date" name="date" type="date" value="{{ old('date', $event['date']) }}"
                                required>
                            @error('date')
                                <small class="event-field-error">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="event-form-grid">
                            <div class="event-form-field">
                                <label for="start_time">Jam Mulai <span>*</span></label>
                                <input id="start_time" name="start_time" type="time"
                                    value="{{ old('start_time', $event['start_time']) }}" required>
                                @error('start_time')
                                    <small class="event-field-error">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="event-form-field">
                                <label for="end_time">Jam Selesai <span>*</span></label>
                                <input id="end_time" name="end_time" type="time"
                                    value="{{ old('end_time', $event['end_time']) }}" required>
                                @error('end_time')
                                    <small class="event-field-error">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>

                        <div class="event-form-field">
                            <label for="quota">Kuota Tiket <span>*</span></label>

                            <input id="quota" name="quota" type="number"
                                value="{{ old('quota', $event['quota'] ?? '') }}"
                                min="{{ max(1, (int) ($event['sold'] ?? 0)) }}" max="200" step="1" required>

                            <small>
                                Kuota tidak boleh lebih rendah daripada jumlah tiket yang sudah terjual
                                ({{ (int) ($event['sold'] ?? 0) }} tiket).
                            </small>

                            @error('quota')
                                <small class="event-field-error">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="event-form-field">
                            <label for="tariff">Tarif Non-Warga / Normal (Rp) <span>*</span></label>
                            <input type="number" id="tariff" name="tariff"
                                value="{{ old('tariff', $event['tariff']) }}" min="0" step="1000" required>
                            <small>Masukkan 0 jika tarif event memang gratis untuk semua pengunjung.</small>
                            @error('tariff')
                                <small class="event-field-error">{{ $message }}</small>
                            @enderror
                        </div>

                        {{-- Ketentuan Tarif Warga Kota Mojokerto --}}
                        <div class="event-form-field event-warga-tariff-section" data-warga-tariff-root>
                            <label>Tarif Warga Kota Mojokerto <span>*</span></label>

                            <div class="event-tariff-mode-grid">
                                <label
                                    class="event-tariff-mode-card {{ $selectedWargaMode === 'free' ? 'is-selected' : '' }}">
                                    <input type="radio" name="warga_tariff_mode" value="free"
                                        @checked($selectedWargaMode === 'free')>
                                    <div class="event-tariff-mode-copy">
                                        <strong>Gratis (Rp 0)</strong>
                                        <span>Tanpa pembayaran, langsung terbit QR</span>
                                    </div>
                                </label>

                                <label
                                    class="event-tariff-mode-card {{ $selectedWargaMode === 'discount' ? 'is-selected' : '' }}">
                                    <input type="radio" name="warga_tariff_mode" value="discount"
                                        @checked($selectedWargaMode === 'discount')>
                                    <div class="event-tariff-mode-copy">
                                        <strong>Berbayar / Diskon</strong>
                                        <span>Harga potongan khusus Warga Kota</span>
                                    </div>
                                </label>
                            </div>

                            @error('warga_tariff_mode')
                                <small class="event-field-error">{{ $message }}</small>
                            @enderror

                            <div class="event-warga-discount-box" data-warga-discount-box
                                @if ($selectedWargaMode !== 'discount') hidden @endif>
                                <div class="event-warga-discount-head">
                                    <label for="warga_tariff">Nominal Khusus Warga Kota (Rp)</label>
                                    <div class="event-discount-presets" aria-label="Preset potongan harga">
                                        <button type="button" class="event-discount-preset"
                                            data-discount-preset="25">-25%</button>
                                        <button type="button" class="event-discount-preset"
                                            data-discount-preset="50">-50%</button>
                                        <button type="button" class="event-discount-preset"
                                            data-discount-preset="75">-75%</button>
                                    </div>
                                </div>

                                <input type="number" id="warga_tariff" name="warga_tariff" min="0"
                                    step="1000" value="{{ $wargaTariffValue }}" placeholder="Contoh: 20000">

                                <div class="event-warga-tariff-preview" data-warga-preview></div>

                                @error('warga_tariff')
                                    <small class="event-field-error">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>

                        <div class="event-form-notice">
                            Perubahan tarif hanya berlaku untuk pemesanan baru. Pemesanan lama tetap mempertahankan
                            referensi tarif sebelumnya.
                        </div>
                    </div>
                </section>
            </div>

            <div class="event-form-actions">
                <a href="{{ route('admin.events.index') }}" class="event-btn event-btn-secondary">
                    Batal
                </a>
                <button type="submit" class="event-btn event-btn-primary">
                    <span class="material-symbols-rounded">save</span>
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const root = document.querySelector('[data-warga-tariff-root]');
            if (!root) return;

            const normalInput = document.getElementById('tariff');
            const wargaInput = document.getElementById('warga_tariff');
            const discountBox = root.querySelector('[data-warga-discount-box]');
            const previewEl = root.querySelector('[data-warga-preview]');
            const radios = root.querySelectorAll('input[name="warga_tariff_mode"]');
            const presetButtons = root.querySelectorAll('[data-discount-preset]');
            const fmt = (n) => 'Rp ' + Number(Math.max(0, Math.round(n || 0))).toLocaleString('id-ID');

            function currentMode() {
                const checked = root.querySelector('input[name="warga_tariff_mode"]:checked');
                return checked ? checked.value : 'free';
            }

            function syncUI() {
                const mode = currentMode();
                const isDiscount = mode === 'discount';

                radios.forEach((radio) => {
                    const card = radio.closest('.event-tariff-mode-card');
                    if (card) card.classList.toggle('is-selected', radio.checked);
                });

                if (discountBox) discountBox.hidden = !isDiscount;
                if (wargaInput) wargaInput.required = isDiscount;

                if (!isDiscount || !previewEl) return;

                const normal = Number(normalInput?.value || 0);
                const warga = Number(wargaInput?.value || 0);

                previewEl.classList.remove('is-error', 'is-savings');

                if (!wargaInput?.value) {
                    previewEl.textContent =
                        'Masukkan nominal khusus Warga Kota atau pilih preset potongan di atas.';
                    return;
                }

                if (warga > normal) {
                    previewEl.classList.add('is-error');
                    previewEl.textContent = 'Tarif Warga Kota tidak boleh melebihi tarif Non-Warga (' + fmt(
                        normal) + ').';
                    return;
                }

                if (warga <= 0) {
                    previewEl.textContent = 'Gunakan mode "Gratis (Rp 0)" jika event ini gratis untuk Warga Kota.';
                    return;
                }

                const savings = normal - warga;
                const pct = normal > 0 ? Math.round((savings / normal) * 100) : 0;

                if (savings > 0) {
                    previewEl.classList.add('is-savings');
                    previewEl.textContent = 'Potongan ' + fmt(savings) + ' (Hemat ' + pct + '% dari tarif normal ' +
                        fmt(normal) + ').';
                } else {
                    previewEl.textContent = 'Tarif Warga Kota sama dengan tarif normal (' + fmt(normal) + ').';
                }
            }

            radios.forEach((radio) => {
                radio.addEventListener('change', () => {
                    if (radio.value === 'discount' && wargaInput && (!wargaInput.value || Number(
                            wargaInput.value) <= 0)) {
                        const normal = Number(normalInput?.value || 0);
                        if (normal > 0) {
                            wargaInput.value = String(Math.max(1000, Math.round((normal * 0.5) /
                                1000) * 1000));
                        }
                    }
                    syncUI();
                });
            });

            presetButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const pct = Number(btn.dataset.discountPreset || 0);
                    const normal = Number(normalInput?.value || 0);
                    if (normal > 0 && wargaInput) {
                        const discounted = Math.round((normal * (100 - pct) / 100) / 1000) * 1000;
                        wargaInput.value = String(Math.max(0, discounted));
                    }
                    syncUI();
                });
            });

            normalInput?.addEventListener('input', syncUI);
            wargaInput?.addEventListener('input', syncUI);

            syncUI();
        });
    </script>
@endsection