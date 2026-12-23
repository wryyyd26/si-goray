@extends('layouts.admin')

@section('title', 'Atur Kuota Reguler')
@section('page', 'Kelola Kuota Reguler')

@section('content')
    <div class="regular-page regular-edit-page">

        {{-- HEADER --}}
        <div class="regular-page-header">
            <div>
                <h1>Atur Kuota Reguler </h1>
                <p>
                    Atur kapasitas dan jam pada sesi reguler yang dipilih.
                </p>
            </div>
        </div>


        {{-- ALERT --}}
        @if (session('success'))
            <div class="regular-alert regular-alert-success">
                <span class="material-symbols-rounded">check_circle</span>
                <div>
                    <strong>Berhasil</strong>
                    <p>{{ session('success') }}</p>
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="regular-alert regular-alert-error">
                <span class="material-symbols-rounded">error</span>
                <div>
                    <strong>Gagal</strong>
                    <p>{{ session('error') }}</p>
                </div>
            </div>
        @endif


        {{-- MAIN GRID --}}
        <div class="regular-form-layout">

            {{-- FORM --}}
            <div class="dashboard-card regular-form-card">

                <div class="regular-form-card-header">
                    <div class="regular-form-icon">
                        <span class="material-symbols-rounded">
                            tune
                        </span>
                    </div>

                    <div>
                        <h3>Pengaturan Kuota</h3>
                        <p>
                            Tentukan kapasitas pengunjung untuk sesi ini.
                        </p>
                    </div>
                </div>


                @if ($errors->any())
                    <div class="regular-alert regular-alert-error" role="alert">
                        <span class="material-symbols-rounded">error</span>
                        <div>
                            <strong>Periksa kembali pengaturan sesi</strong>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <form action="{{ route('admin.reguler.slots.update', ['slotId' => $slot['id']]) }}" method="POST"
                    class="regular-setting-form">
                    @csrf
                    @method('PUT')


                    {{-- TANGGAL --}}
                    <div class="regular-form-group">

                        <label>
                            Tanggal Kunjungan
                        </label>

                        <div class="regular-readonly-field">

                            <span class="material-symbols-rounded">
                                calendar_today
                            </span>

                            <div>
                                <strong>
                                    {{ \Carbon\Carbon::parse($slot['date'])->translatedFormat('d F Y') }}
                                </strong>

                                <small>
                                    {{ \Carbon\Carbon::parse($slot['date'])->translatedFormat('l') }}
                                </small>
                            </div>

                        </div>

                        <small class="regular-form-help">
                            Tanggal ditentukan dari daftar kuota harian.
                        </small>

                    </div>

                    {{-- JAM KUNJUNGAN --}}
                    <div class="regular-form-group">

                        <label>
                            Jam Kunjungan
                            <span class="required">*</span>
                        </label>

                        <div class="regular-time-inputs">

                            <div class="regular-time-input">

                                <span class="material-symbols-rounded">
                                    schedule
                                </span>

                                <div>

                                    <small>
                                        Jam Mulai
                                    </small>

                                    <input type="time" name="start_time"
                                        value="{{ old('start_time', $slot['start_time']) }}" required>

                                </div>

                            </div>


                            <div class="regular-time-separator">
                                sampai
                            </div>


                            <div class="regular-time-input">

                                <span class="material-symbols-rounded">
                                    schedule
                                </span>

                                <div>

                                    <small>
                                        Jam Selesai
                                    </small>

                                    <input type="time" name="end_time" value="{{ old('end_time', $slot['end_time']) }}"
                                        required>

                                </div>

                            </div>

                        </div>

                        @error('start_time')
                            <small class="regular-form-error">
                                {{ $message }}
                            </small>
                        @enderror

                        @error('end_time')
                            <small class="regular-form-error">
                                {{ $message }}
                            </small>
                        @enderror

                        <small class="regular-form-help">
                            Jam otomatis mengikuti pengaturan sistem dan dapat
                            disesuaikan oleh admin untuk sesi ini.
                        </small>

                    </div>


                    {{-- KUOTA --}}
                    <div class="regular-form-group">

                        <label for="quota">
                            Kuota Sesi
                            <span class="required">*</span>
                        </label>

                        <div class="regular-input-wrapper">

                            <span class="material-symbols-rounded">
                                group
                            </span>

                            <input type="number" id="quota" name="quota" value="{{ old('quota', $slot['quota']) }}"
                                min="{{ $slot['used'] }}" required>

                            <span class="regular-input-suffix">
                                orang
                            </span>

                        </div>

                        @error('quota')
                            <small class="regular-form-error">
                                {{ $message }}
                            </small>
                        @else
                            <small class="regular-form-help">
                                Kuota tidak boleh lebih kecil dari jumlah pengunjung
                                yang sudah terdaftar.
                            </small>
                        @enderror

                    </div>


                    {{-- STATUS --}}
                    <div class="regular-form-group">

                        <label>
                            Status Sesi
                            <span class="required">*</span>
                        </label>

                        <div class="regular-status-options">

                            {{-- ACTIVE --}}
                            <label class="regular-status-option">
                                <input type="radio" name="status" value="active"
                                    {{ old('status', $slot['status']) === 'active' ? 'checked' : '' }}>

                                <div class="regular-status-option-content">

                                    <span class="regular-status-option-icon active">
                                        <span class="material-symbols-rounded">
                                            check_circle
                                        </span>
                                    </span>

                                    <div>
                                        <strong>Aktif</strong>
                                        <small>
                                            Pengunjung dapat melakukan booking
                                            pada sesi ini.
                                        </small>
                                    </div>

                                </div>

                            </label>


                            {{-- INACTIVE --}}
                            <label class="regular-status-option">
                                <input type="radio" name="status" value="inactive"
                                    {{ old('status', $slot['status']) === 'inactive' ? 'checked' : '' }}>

                                <div class="regular-status-option-content">

                                    <span class="regular-status-option-icon inactive">
                                        <span class="material-symbols-rounded">
                                            block
                                        </span>
                                    </span>

                                    <div>
                                        <strong>Nonaktif</strong>
                                        <small>
                                            Pengunjung tidak dapat melakukan
                                            booking pada sesi ini.
                                        </small>
                                    </div>

                                </div>

                            </label>

                        </div>

                        @error('status')
                            <small class="regular-form-error">
                                {{ $message }}
                            </small>
                        @enderror

                    </div>


                    {{-- ACTION --}}
                    <div class="regular-form-actions">

                        <a href="{{ route('admin.reguler.index') }}" class="regular-btn regular-btn-secondary">
                            <span class="material-symbols-rounded">
                                arrow_back
                            </span>

                            Batal
                        </a>

                        <button type="submit" class="regular-btn regular-btn-primary">
                            <span class="material-symbols-rounded">
                                save
                            </span>

                            Simpan Perubahan
                        </button>

                    </div>

                </form>

            </div>


            {{-- SUMMARY --}}
            <div class="regular-form-sidebar">

                {{-- STATUS CURRENT --}}
                <div class="dashboard-card regular-info-card">

                    <div class="regular-info-header">
                        <div class="regular-info-heading-icon">
                            <span class="material-symbols-rounded">analytics</span>
                        </div>

                        <div class="regular-info-heading-text">
                            <h3>Ringkasan Kuota</h3>
                            <p>Informasi penggunaan kuota sesi</p>
                        </div>
                    </div>

                    <div class="regular-info-date">
                        <div class="regular-info-date-icon">
                            <span class="material-symbols-rounded">calendar_month</span>
                        </div>

                        <div>
                            <span class="regular-info-date-label">Tanggal operasional</span>
                            <strong>
                                {{ \Carbon\Carbon::parse($slot['date'])->translatedFormat('d F Y') }}
                            </strong>
                        </div>
                    </div>

                    <div class="regular-info-list">

                        <div class="regular-info-row">
                            <div class="regular-info-label">
                                <span class="regular-info-dot quota-dot"></span>
                                <span>Kuota tersedia</span>
                            </div>
                            <strong>{{ number_format($slot['quota']) }}</strong>
                        </div>

                        <div class="regular-info-row">
                            <div class="regular-info-label">
                                <span class="regular-info-dot used-dot"></span>
                                <span>Kuota terpakai</span>
                            </div>
                            <strong>{{ number_format($slot['used']) }}</strong>
                        </div>

                        <div class="regular-info-row regular-info-row-remaining">
                            <div class="regular-info-label">
                                <span class="regular-info-dot remaining-dot"></span>
                                <span>Sisa kuota</span>
                            </div>
                            <strong>
                                {{ number_format(max($slot['quota'] - $slot['used'], 0)) }}
                            </strong>
                        </div>

                    </div>

                    @php
                        $percentage = $slot['quota'] > 0 ? min(($slot['used'] / $slot['quota']) * 100, 100) : 0;
                    @endphp

                    <div class="regular-info-progress">

                        <div class="regular-info-progress-header">
                            <div>
                                <span class="regular-info-progress-title">Penggunaan kuota</span>
                                <span class="regular-info-progress-subtitle">
                                    {{ number_format($slot['used']) }} dari {{ number_format($slot['quota']) }} kuota
                                </span>
                            </div>

                            <strong>{{ number_format($percentage, 0) }}%</strong>
                        </div>

                        <div class="regular-progress" role="progressbar" aria-label="Penggunaan kuota" aria-valuemin="0"
                            aria-valuemax="100" aria-valuenow="{{ (int) round($percentage) }}">
                            <div class="regular-progress-bar" data-progress="{{ (float) $percentage }}"></div>
                        </div>

                        <script>
                            const regularProgressBar = document.querySelector('.regular-progress-bar');
                            if (regularProgressBar) {
                                regularProgressBar.style.width = `${regularProgressBar.dataset.progress}%`;
                            }
                        </script>

                        <div class="regular-info-progress-footer">
                            <span>0%</span>
                            <span>100%</span>
                        </div>

                    </div>

                </div>



                {{-- INFORMATION --}}
                <div class="regular-setting-note">

                    <span class="material-symbols-rounded">
                        info
                    </span>

                    <div>
                        <strong>Perhatian</strong>

                        <p>
                            Jumlah terpakai berasal dari data booking dan tidak
                            dapat diubah melalui halaman ini.
                        </p>

                        <p>
                            Jika tanggal dinonaktifkan, tanggal tetap tersimpan
                            tetapi tidak dapat digunakan untuk booking baru.
                        </p>
                    </div>

                </div>

            </div>

        </div>

    </div>

@endsection
