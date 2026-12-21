@extends('layouts.admin')

@section('title', 'Tiket Reguler')
@section('page', 'Tiket Reguler')

@section('content')
    @php
        // Normalisasi data sesi dari controller untuk komponen tampilan Admin.
        $selectedSlots = collect($selectedSlots ?? []);
        $selectedDate = $selectedDate ?? request('date');

        // PRIORITAS EVENT: jika tanggal memiliki event AKTIF, kalender menampilkan event.
        // Data slot reguler tidak dihapus dan tidak diubah.
        $eventMonth = \Carbon\CarbonImmutable::createFromFormat('!Y-m', $monthKey);
        $calendarEvents = \Illuminate\Support\Facades\DB::table('event_schedules as es')
            ->join('events as e', 'e.id', '=', 'es.event_id')
            ->where('e.status', 'AKTIF')
            ->whereBetween('es.tanggal', [
                $eventMonth->startOfMonth()->toDateString(),
                $eventMonth->endOfMonth()->toDateString(),
            ])
            ->orderBy('es.tanggal')
            ->orderBy('es.jam_mulai')
            ->get([
                'es.tanggal',
                'es.event_id',
                'es.jam_mulai',
                'es.jam_selesai',
                'es.kapasitas as kuota',
                'es.kuota_terpakai as terjual',
                'e.nama_event',
                'e.deskripsi',
                'e.status',
            ])
            ->groupBy(fn($item) => substr((string) $item->tanggal, 0, 10));

    @endphp

    <div class="regular-page">
        <div class="regular-page-header">
            <div>
                <h1>Kelola Tiket Reguler</h1>
                <p>Pantau kapasitas tiket reguler, atur kuota bulanan, dan kelola sesi berdasarkan tanggal.</p>
            </div>
        </div>


        {{-- =====================================================
    FLASH MESSAGE
===================================================== --}}

        @if (session('success'))
            <div class="regular-alert regular-alert-success" role="status">

                <span class="material-symbols-rounded">
                    check_circle
                </span>

                <div>
                    <strong>Berhasil</strong>
                    <p>{{ session('success') }}</p>
                </div>

            </div>
        @endif

        @if (session('error'))
            <div class="regular-alert regular-alert-error" role="alert">

                <span class="material-symbols-rounded">
                    error
                </span>

                <div>
                    <strong>Perubahan Gagal</strong>
                    <p>{{ session('error') }}</p>
                </div>

            </div>
        @endif


        {{-- RINGKASAN BULAN --}}
        <div class="regular-summary-grid">
            <div class="regular-summary-card regular-card-red">
                <div class="regular-summary-top">
                    <span class="regular-summary-icon"><span
                            class="material-symbols-rounded">confirmation_number</span></span>
                    <span class="regular-summary-label">Total Kuota Bulan Ini</span>
                </div>
                <strong>{{ number_format($totalQuota ?? 0, 0, ',', '.') }}</strong>
                <p>Akumulasi kuota slot pada {{ $calendarMonthLabel ?? '' }}</p>
            </div>

            <div class="regular-summary-card regular-card-green">
                <div class="regular-summary-top">
                    <span class="regular-summary-icon"><span class="material-symbols-rounded">groups</span></span>
                    <span class="regular-summary-label">Sudah Terpakai</span>
                </div>
                <strong>{{ number_format($totalUsed ?? 0, 0, ',', '.') }}</strong>
                <p>Total tiket terpakai pada bulan ini</p>
            </div>

            <div class="regular-summary-card regular-card-blue">
                <div class="regular-summary-top">
                    <span class="regular-summary-icon"><span class="material-symbols-rounded">event_available</span></span>
                    <span class="regular-summary-label">Sisa Kuota</span>
                </div>
                <strong>{{ number_format($totalRemaining ?? 0, 0, ',', '.') }}</strong>
                <p>Kuota yang masih tersedia pada bulan ini</p>
            </div>
        </div>


        {{-- PENGATURAN RETRIBUSI NON-WARGA KOTA --}}
        <section class="regular-tariff-card" aria-labelledby="regularTariffTitle">
            <div class="regular-tariff-copy">
                <div class="regular-tariff-icon">
                    <span class="material-symbols-rounded">payments</span>
                </div>
                <div>
                    <h2 id="regularTariffTitle">Pengaturan Retribusi</h2>
                    <p>Atur tarif tiket reguler untuk pengunjung yang bukan warga Kota Mojokerto.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.reguler.tarif.update') }}" class="regular-tariff-form">
                @csrf
                @method('PUT')

                <label for="nonWargaPrice">Retribusi Non-Warga Kota</label>
                <div class="regular-tariff-input-row">
                    <span class="regular-currency-prefix">Rp</span>
                    <input type="number" id="nonWargaPrice" name="non_warga_price" min="1" max="999999999"
                        step="1" value="{{ old('non_warga_price', $nonWargaPrice ?? '') }}"
                        placeholder="Masukkan nominal retribusi" required>
                    <button type="submit" class="regular-btn regular-btn-primary">
                        <span class="material-symbols-rounded">save</span>
                        Simpan Retribusi
                    </button>
                </div>
                @error('non_warga_price')
                    <small class="regular-field-error">{{ $message }}</small>
                @enderror
            </form>
        </section>

        {{-- KALENDER BULANAN --}}
        <div class="regular-table-card regular-calendar-card">
            <div class="regular-table-header regular-calendar-header">
                <div class="regular-table-title">
                    <div class="regular-title-icon">
                        <span class="material-symbols-rounded">calendar_month</span>
                    </div>
                    <div>
                        <h2>Kalender Tiket Reguler</h2>
                        <p>Pilih tanggal untuk melihat detail kuota dan mengatur sesi.</p>
                    </div>
                </div>

                <nav class="regular-calendar-navigation" aria-label="Navigasi bulan kalender">
                    <a href="{{ route('admin.reguler.index', ['month' => $previousMonth]) }}"
                        class="regular-calendar-nav-button" aria-label="Bulan sebelumnya" title="Bulan sebelumnya">
                        <span class="material-symbols-rounded">chevron_left</span>
                    </a>

                    <span class="regular-calendar-month-label">{{ $calendarMonthLabel }}</span>

                    <a href="{{ route('admin.reguler.index', ['month' => $nextMonth]) }}"
                        class="regular-calendar-nav-button" aria-label="Bulan berikutnya" title="Bulan berikutnya">
                        <span class="material-symbols-rounded">chevron_right</span>
                    </a>

                    <a href="{{ route('admin.reguler.index', ['month' => now()->format('Y-m')]) }}"
                        class="regular-calendar-current-link">
                        Bulan ini
                    </a>

                    <button type="button" class="regular-btn regular-btn-primary regular-monthly-quota-trigger"
                        id="openMonthlyQuotaModal">
                        <span class="material-symbols-rounded">tune</span>
                        Atur Kuota Bulanan
                    </button>
                </nav>
            </div>

            <div class="regular-calendar-content">
                <div class="regular-calendar-legend" aria-label="Keterangan status kalender">
                    <span><i class="regular-calendar-legend-dot is-available"></i>Tersedia</span>
                    <span><i class="regular-calendar-legend-dot is-warning"></i>Hampir habis</span>
                    <span><i class="regular-calendar-legend-dot is-full"></i>Habis</span>
                    <span><i class="regular-calendar-legend-dot is-inactive"></i>Nonaktif</span>
                </div>

                <div class="regular-calendar-scroll">
                    <div class="regular-calendar-weekdays" aria-hidden="true">
                        @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $weekday)
                            <div class="regular-calendar-weekday">{{ $weekday }}</div>
                        @endforeach
                    </div>

                    <div class="regular-calendar-grid">
                        @foreach ($calendarCells as $cell)
                            @if ($cell === null)
                                <div class="regular-calendar-placeholder" aria-hidden="true"></div>
                            @else
                                @php
                                    $cellSlots = collect($cell['slots'] ?? []);

                                    // Controller adalah sumber utama; query event aktif menjaga
                                    // prioritas EVENT jika calendarCells belum menyertakan event.
                                    $cellEvents = collect($cell['events'] ?? []);
                                    if ($cellEvents->isEmpty()) {
                                        $cellEvents = $calendarEvents->get($cell['date'], collect());
                                    }
                                    $cellEvents = $cellEvents->map(function ($item) {
                                        $event = (array) $item;
                                        $event['nama_event'] =
                                            $event['nama_event'] ?? ($event['title'] ?? ($event['name'] ?? 'Event'));
                                        $event['jam_mulai'] =
                                            $event['jam_mulai'] ?? ($event['start_time'] ?? ($event['start'] ?? null));
                                        $event['jam_selesai'] =
                                            $event['jam_selesai'] ?? ($event['end_time'] ?? ($event['end'] ?? null));
                                        $eventId = $event['event_id'] ?? ($event['id'] ?? null);
                                        $event['admin_url'] = $eventId ? route('admin.events.edit', $eventId) : null;
                                        return $event;
                                    });
                                    $cellHasEvent = $cellEvents->isNotEmpty();

                                    $cellSelected = $cell['date'] === $selectedDate;
                                    $cellIsToday = $cell['date'] === now()->toDateString();
                                    $cellQuota = $cellSlots->sum(fn($item) => (int) ($item['quota'] ?? 0));
                                    $cellUsed = $cellSlots->sum(fn($item) => (int) ($item['used'] ?? 0));
                                    $cellRemaining = max($cellQuota - $cellUsed, 0);
                                    $cellPercentage =
                                        $cellQuota > 0 ? min((int) round(($cellUsed / $cellQuota) * 100), 100) : 0;

                                    if ($cellSlots->isEmpty()) {
                                        $cellStatusLabel = 'Belum diatur';
                                        $cellStatusClass = 'unconfigured';
                                    } elseif ($cellSlots->every(fn($item) => ($item['status'] ?? '') === 'inactive')) {
                                        $cellStatusLabel = 'Nonaktif';
                                        $cellStatusClass = 'inactive';
                                    } elseif ($cellRemaining <= 0) {
                                        $cellStatusLabel = 'Habis';
                                        $cellStatusClass = 'full';
                                    } elseif ($cellPercentage >= 80) {
                                        $cellStatusLabel = 'Hampir habis';
                                        $cellStatusClass = 'warning';
                                    } else {
                                        $cellStatusLabel = 'Tersedia';
                                        $cellStatusClass = 'available';
                                    }
                                @endphp
                                <a href="{{ route('admin.reguler.index', ['month' => $monthKey, 'date' => $cell['date']]) }}"
                                    class="regular-calendar-day {{ $cellHasEvent ? 'has-slot status-event' : ($cellSlots->isNotEmpty() ? 'has-slot status-' . $cellStatusClass : 'no-slot') }} {{ $cellSelected ? 'is-selected' : '' }} {{ $cellIsToday ? 'is-today' : '' }}"
                                    data-date="{{ $cell['date'] }}"
                                    data-date-label="{{ \Carbon\Carbon::parse($cell['date'])->locale('id')->translatedFormat('l, d F Y') }}"
                                    data-has-event="{{ $cellHasEvent ? '1' : '0' }}"
                                    data-slots="{{ $cellSlots->values()->toJson() }}"
                                    data-events="{{ $cellEvents->values()->toJson() }}" aria-haspopup="dialog"
                                    aria-controls="regularDetailModal"
                                    aria-label="{{ $cellHasEvent ? 'Lihat Event' : 'Lihat slot reguler' }} tanggal {{ $cell['date'] }}"
                                    @if ($cellSelected) aria-current="date" @endif>

                                    <div class="regular-calendar-day-top">
                                        <span class="regular-calendar-day-number">{{ $cell['day'] }}</span>

                                        <div class="regular-calendar-day-top-right">
                                            @if ($cellIsToday)
                                                <span class="regular-calendar-today-label">Hari ini</span>
                                            @endif

                                            @if ($cellHasEvent)
                                                <span class="calendar-status-badge event">Event</span>
                                            @elseif ($cellSlots->contains(fn($item) => ($item['status'] ?? 'active') === 'active'))
                                                <span class="calendar-status-badge active">Active</span>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($cellHasEvent)
                                        @php
                                            $firstEvent = $cellEvents->first();
                                            $firstEventTitle = (string) data_get($firstEvent, 'nama_event', 'Event');
                                            $firstEventStart = substr((string) data_get($firstEvent, 'jam_mulai', ''), 0, 5);
                                            $firstEventEnd = substr((string) data_get($firstEvent, 'jam_selesai', ''), 0, 5);
                                            $firstEventTime = ($firstEventStart !== '' && $firstEventEnd !== '')
                                                ? "{$firstEventStart}–{$firstEventEnd} WIB"
                                                : null;
                                        @endphp
                                        <div class="regular-calendar-event-body">
                                            <strong class="regular-calendar-event-title" title="{{ $firstEventTitle }}">
                                                {{ $firstEventTitle }}
                                            </strong>
                                            @if ($cellEvents->count() > 1)
                                                <span class="regular-calendar-event-meta">
                                                    +{{ $cellEvents->count() - 1 }} jadwal event lainnya
                                                </span>
                                            @elseif ($firstEventTime)
                                                <span class="regular-calendar-event-meta">
                                                    {{ $firstEventTime }}
                                                </span>
                                            @endif
                                        </div>
                                        <span class="regular-calendar-event-cta">
                                            <span class="material-symbols-rounded" aria-hidden="true">visibility</span>
                                            <span>Lihat Event</span>
                                        </span>
                                    @elseif ($cellSlots->isNotEmpty())
                                        <span class="regular-calendar-cell-status status-{{ $cellStatusClass }}">
                                            {{ $cellStatusLabel }}
                                        </span>

                                        <div class="regular-calendar-day-metrics">
                                            <span><strong>{{ number_format($cellQuota, 0, ',', '.') }}</strong>
                                                kuota</span>
                                            <span>{{ number_format($cellRemaining, 0, ',', '.') }} tersisa</span>
                                        </div>

                                        <div class="regular-calendar-mini-progress" aria-hidden="true">
                                            <span class="status-{{ $cellStatusClass }}"
                                                data-percentage="{{ $cellPercentage }}"></span>
                                        </div>
                                    @else
                                        <span class="regular-calendar-unconfigured">
                                            <span class="material-symbols-rounded">event_busy</span>
                                            Belum diatur
                                        </span>
                                    @endif

                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>


                {{-- Detail tanggal sekarang ditampilkan melalui popup. --}}
            </div>
        </div>
    </div>

    {{-- POPUP PENGATURAN KUOTA BULANAN --}}
    <div class="regular-modal-overlay" id="monthlyQuotaModal" aria-hidden="true"
        data-has-validation-errors="{{ $errors->has('quota_per_session') || $errors->has('month') ? '1' : '0' }}">
        <section class="regular-modal regular-monthly-quota-modal" role="dialog" aria-modal="true"
            aria-labelledby="monthlyQuotaTitle">
            <div class="regular-modal-header">
                <div>
                    <span class="regular-modal-eyebrow">PENGATURAN KAPASITAS</span>
                    <h2 id="monthlyQuotaTitle">Atur Kuota Bulanan</h2>
                    <p>Tentukan kuota yang sama untuk setiap sesi reguler pada bulan terpilih.</p>
                </div>
                <button type="button" class="regular-modal-close" id="closeMonthlyQuotaModal"
                    aria-label="Tutup pengaturan kuota bulanan">
                    <span class="material-symbols-rounded">close</span>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.reguler.kuota-bulanan.store') }}"
                class="regular-monthly-quota-form">
                @csrf
                <input type="hidden" name="month" value="{{ $monthKey }}">

                <div class="regular-monthly-selected-month">
                    <span class="material-symbols-rounded">calendar_month</span>
                    <div>
                        <small>Bulan yang dipilih</small>
                        <strong>{{ $calendarMonthLabel }}</strong>
                    </div>
                </div>

                <div class="regular-form-field regular-monthly-quota-field">

                    <label for="monthlyQuotaPerSession">
                        Kuota untuk setiap sesi
                    </label>

                    <div class="regular-monthly-number-field">
                        <input type="number" id="monthlyQuotaPerSession" name="quota_per_session" min="1"
                            max="100000" step="1" value="{{ old('quota_per_session') }}"
                            placeholder="Contoh: 200" required>
                        <span>per sesi</span>
                    </div>

                    <small class="regular-monthly-quota-help">
                        <span class="material-symbols-rounded">info</span>
                        Masukkan jumlah kuota yang akan diterapkan
                        secara otomatis pada masing-masing sesi 1 sampai 6.
                    </small>

                    @error('quota_per_session')
                        <small class="regular-field-error">{{ $message }}</small>
                    @enderror

                    @error('month')
                        <small class="regular-field-error">{{ $message }}</small>
                    @enderror

                </div>


                <div class="regular-monthly-quota-note">
                    <span class="material-symbols-rounded">info</span>
                    <div>
                        <strong>Ketentuan penerapan kuota</strong>
                        <ul>
                            <li>Saat memasuki bulan baru, 6 sesi reguler aktif (08:00–20:00) otomatis dibuat mengikuti kuota bulan terakhir (atau bawaan 200 tiket/sesi).</li>
                            <li>Angka yang dimasukkan di sini menjadi kuota baru untuk setiap sesi (bukan total kuota seluruh bulan) dan langsung memperbarui seluruh sesi aktif pada bulan terpilih.</li>
                            <li>Tanggal yang belum memiliki sesi akan otomatis dibuatkan 6 sesi aktif, sedangkan tanggal lampau dan tanggal dengan event aktif tidak diubah.</li>
                            <li>Jika tiket terpakai pada salah satu sesi melebihi kuota baru, seluruh perubahan dibatalkan.
                            </li>
                            <li>Kuota setiap sesi tetap dapat diubah kembali melalui Detail Slot Reguler → Atur Sesi.</li>
                        </ul>
                    </div>
                </div>

                <div class="regular-modal-actions">
                    <button type="button" class="regular-btn regular-btn-secondary" id="cancelMonthlyQuota">
                        Batal
                    </button>
                    <button type="submit" class="regular-btn regular-btn-primary">
                        <span class="material-symbols-rounded">done_all</span>
                        Terapkan ke Semua Sesi
                    </button>
                </div>
            </form>
        </section>
    </div>

    {{-- POPUP DETAIL SLOT: dipakai untuk tanggal reguler maupun tanggal Event. --}}
    <div class="regular-modal-overlay regular-detail-overlay" id="regularDetailModal" aria-hidden="true">
        <section class="regular-modal regular-detail-modal" role="dialog" aria-modal="true"
            aria-labelledby="regularDetailTitle" aria-describedby="regularDetailDate">
            <div class="regular-modal-header">
                <div>
                    <span class="regular-modal-eyebrow">MANAJEMEN TIKET REGULER</span>
                    <h2 id="regularDetailTitle">Detail Slot Reguler</h2>
                    <p id="regularDetailDate">Tanggal yang dipilih</p>
                </div>
                <button type="button" class="regular-modal-close" id="closeRegularDetailModal"
                    aria-label="Tutup detail slot">
                    <span class="material-symbols-rounded">close</span>
                </button>
            </div>

            <div class="regular-detail-body">
                <div class="regular-detail-event-warning" id="regularDetailEventWarning" hidden>
                    <span class="material-symbols-rounded" aria-hidden="true">event_busy</span>
                    <div>
                        <strong>Tanggal memiliki Event</strong>
                        <p>Seluruh penjualan tiket reguler pada tanggal ini ditutup karena GOR digunakan untuk event.</p>
                    </div>
                </div>

                <div class="regular-detail-regular-content" id="regularDetailRegularContent">
                    <div class="regular-detail-stats" aria-live="polite">
                        <div class="regular-detail-stat">
                            <span>Total sesi</span>
                            <strong id="regularDetailSessionCount">0</strong>
                        </div>
                        <div class="regular-detail-stat">
                            <span>Total kuota</span>
                            <strong id="regularDetailQuota">0</strong>
                        </div>
                        <div class="regular-detail-stat">
                            <span>Tiket terjual</span>
                            <strong id="regularDetailUsed">0</strong>
                        </div>
                    </div>

                    <div class="regular-detail-usage">
                        <div class="regular-detail-usage-heading">
                            <span>Penggunaan kuota</span>
                            <strong id="regularDetailPercentage">0%</strong>
                        </div>
                        <div class="regular-detail-progress" aria-hidden="true">
                            <span id="regularDetailProgressBar"></span>
                        </div>
                        <small id="regularDetailRemaining">Sisa kuota: 0</small>
                    </div>

                    <section class="regular-detail-section" aria-labelledby="regularDetailSessionsHeading">
                        <div class="regular-detail-section-heading">
                            <div>
                                <h3 id="regularDetailSessionsHeading">Daftar Sesi</h3>
                                <p>Ringkasan kuota dan status sesi. Pilih Atur Sesi untuk mengubah pengaturannya.</p>
                            </div>
                        </div>
                        <div class="regular-detail-session-list" id="regularDetailSessionList"
                            data-slot-route-template="{{ route('admin.reguler.slots.edit', ['slotId' => '__SLOT_ID__']) }}">
                        </div>
                    </section>

                </div> {{-- Akhir konten reguler --}}

                <section class="regular-detail-section" id="regularDetailEventSection"
                    aria-labelledby="regularDetailEventHeading" hidden>
                    <div class="regular-detail-section-heading">
                        <div>
                            <h3 id="regularDetailEventHeading">Informasi Event</h3>
                            <p>Event yang berlangsung pada tanggal ini.</p>
                        </div>
                    </div>
                    <div class="regular-detail-event-list" id="regularDetailEventList"></div>
                </section>
            </div>

            <div class="regular-modal-actions regular-detail-actions">
                <button type="button" class="regular-btn regular-btn-secondary" id="closeRegularDetailFooter">
                    Tutup
                </button>
            </div>
        </section>
    </div>

    {{-- Tombol Atur Sesi ditampilkan langsung pada setiap baris sesi. --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sessionList = document.getElementById('regularDetailSessionList');
            if (!sessionList) return;

            const routeTemplate = sessionList.dataset.slotRouteTemplate || '';
            const detailModal = document.getElementById('regularDetailModal');
            const regularContent = document.getElementById('regularDetailRegularContent');
            const eventSection = document.getElementById('regularDetailEventSection');
            const eventWarning = document.getElementById('regularDetailEventWarning');
            const eventList = document.getElementById('regularDetailEventList');
            const detailTitle = document.getElementById('regularDetailTitle');
            let currentEvents = [];
            let currentSlots = [];
            let isEventDay = false;

            const numberFormat = new Intl.NumberFormat('id-ID');

            function createElement(tag, className, text) {
                const element = document.createElement(tag);
                if (className) element.className = className;
                if (text !== undefined && text !== null) element.textContent = text;
                return element;
            }

            function renderSessionList() {
                sessionList.replaceChildren();

                if (isEventDay) return;

                if (!currentSlots.length) {
                    sessionList.appendChild(createElement(
                        'div',
                        'regular-detail-empty',
                        'Belum ada sesi reguler yang tersedia pada tanggal ini.'
                    ));
                    return;
                }

                currentSlots.forEach(function(slot, index) {
                    const quota = Math.max(0, Number(slot.quota || 0));
                    const used = Math.max(0, Number(slot.used || 0));
                    const remaining = Math.max(0, quota - used);
                    const active = String(slot.status || 'active').toLowerCase() === 'active';
                    const full = active && quota > 0 && remaining === 0;

                    const row = createElement('article', 'regular-detail-session-item');
                    const info = createElement('div', 'regular-detail-session-info');
                    const heading = createElement('div', 'regular-detail-session-heading');
                    const title = createElement('strong', '', 'Sesi ' + (index + 1));
                    const status = createElement(
                        'span',
                        'regular-detail-status ' + (!active ? 'is-inactive' : (full ? 'is-full' :
                            'is-active')),
                        !active ? 'Nonaktif' : (full ? 'Habis' : 'Aktif')
                    );
                    const start = String(slot.start_time || '').slice(0, 5);
                    const end = String(slot.end_time || '').slice(0, 5);
                    const time = createElement('span', 'regular-detail-session-time', start + '–' + end +
                        ' WIB');
                    const stats = createElement(
                        'span',
                        'regular-detail-session-stats',
                        'Terjual ' + numberFormat.format(used) +
                        ' · Kuota ' + numberFormat.format(quota) +
                        ' · Tersisa ' + numberFormat.format(remaining)
                    );

                    heading.append(title, status);
                    info.append(heading, time, stats);
                    row.appendChild(info);

                    if (routeTemplate && routeTemplate.includes('__SLOT_ID__')) {
                        const action = createElement('a', 'regular-detail-session-action');
                        action.href = routeTemplate.replace(
                            '__SLOT_ID__',
                            encodeURIComponent(String(slot.id))
                        );
                        action.setAttribute('aria-label', 'Atur Sesi ' + (index + 1));
                        const icon = createElement('span', 'material-symbols-rounded', 'tune');
                        icon.setAttribute('aria-hidden', 'true');
                        const label = createElement('span', '', 'Atur Sesi');
                        action.append(icon, label);
                        row.appendChild(action);
                    }

                    sessionList.appendChild(row);
                });
            }

            // Dua mode dalam satu popup. Data yang belum tersedia tidak dianggap nol.
            function renderEventList() {
                eventList.replaceChildren();
                if (!currentEvents.length) {
                    eventList.append(createElement('div', 'regular-detail-empty',
                        'Informasi event belum tersedia.'));
                    return;
                }
                const numeric = value => value !== null && value !== undefined && value !== '' && Number.isFinite(
                    Number(value));
                const count = value => numeric(value) ? numberFormat.format(Number(value)) + ' tiket' :
                    'Belum tersedia';
                currentEvents.forEach(event => {
                    const card = createElement('article', 'regular-detail-event-card');
                    const header = createElement('div', 'regular-detail-event-card-header');
                    const copy = createElement('div', 'regular-detail-event-copy');
                    const name = event.nama_event || event.title || 'Event';
                    copy.append(createElement('span', 'regular-detail-event-kicker', 'JADWAL EVENT'),
                        createElement('h4', '', name));
                    header.append(copy);
                    const status = String(event.status || '').toUpperCase();
                    if (status) header.append(createElement('span', 'regular-detail-event-status' + (
                            status === 'AKTIF' || status === 'ACTIVE' ? ' is-active' : ''),
                        status === 'AKTIF' || status === 'ACTIVE' ? 'Aktif' : event.status));
                    card.append(header);
                    const description = event.deskripsi || event.description;
                    if (description) card.append(createElement('p', 'regular-detail-event-description',
                        description));
                    const grid = createElement('div', 'regular-detail-event-grid');

                    function metric(icon, label, value) {
                        const item = createElement('div', 'regular-detail-event-info');
                        const symbol = createElement('span',
                            'material-symbols-rounded regular-detail-event-metric-icon', icon);
                        symbol.setAttribute('aria-hidden', 'true');
                        const content = createElement('div', 'regular-detail-event-metric-copy');
                        content.append(createElement('span', 'regular-detail-event-label', label),
                            createElement('strong', 'regular-detail-event-value', value));
                        item.append(symbol, content);
                        grid.append(item);
                    }
                    const start = String(event.jam_mulai || event.start_time || '').slice(0, 5);
                    const end = String(event.jam_selesai || event.end_time || '').slice(0, 5);
                    metric('schedule', 'Waktu pelaksanaan', start && end ? start + ' – ' + end + ' WIB' :
                        'Belum tersedia');
                    const tariff = event.tariff ?? event.tarif;
                    metric('payments', 'Tarif event (Non-Warga)', numeric(tariff) ? (Number(tariff) === 0 ? 'Gratis' :
                        'Rp ' + numberFormat.format(Number(tariff))) : 'Belum tersedia');
                    metric('confirmation_number', 'Kuota event', count(event.kuota ?? event.quota));
                    metric('sell', 'Tiket terjual', count(event.terjual ?? event.sold));
                    card.append(grid);
                    if (event.admin_url) {
                        const actions = createElement('div', 'regular-detail-event-actions');
                        const link = createElement('a',
                            'regular-btn regular-btn-primary regular-detail-event-link');
                        link.href = event.admin_url;
                        link.setAttribute('aria-label', 'Lihat Event: ' + name);
                        const icon = createElement('span', 'material-symbols-rounded', 'arrow_forward');
                        icon.setAttribute('aria-hidden', 'true');
                        link.append(createElement('span', '', 'Lihat Event'), icon);
                        actions.append(link);
                        card.append(actions);
                    }
                    eventList.append(card);
                });
            }

            function renderDetailMode() {
                detailModal.classList.toggle('is-event-day', isEventDay);
                regularContent.hidden = isEventDay;
                eventSection.hidden = !isEventDay;
                eventWarning.hidden = !isEventDay;
                detailTitle.textContent = isEventDay ? 'Detail Event' : 'Detail Slot Reguler';
                if (isEventDay) {
                    sessionList.replaceChildren();
                    renderEventList();
                } else {
                    eventList.replaceChildren();
                    renderSessionList();
                }
            }

            // Ambil data sesi dari tanggal yang diklik. Render dijadwalkan setelah
            // handler popup kalender selesai memperbarui ringkasan tanggal.
            document.querySelectorAll('.regular-calendar-day[data-slots]').forEach(function(day) {
                day.addEventListener('click', function() {
                    try {
                        const parsed = JSON.parse(day.dataset.slots || '[]');
                        currentSlots = Array.isArray(parsed) ? parsed.filter(slot => slot && slot
                            .id) : [];
                    } catch (error) {
                        currentSlots = [];
                        console.warn('Data sesi reguler tidak valid.', error);
                    }

                    isEventDay = day.dataset.hasEvent === '1';
                    try {
                        const parsedEvents = JSON.parse(day.dataset.events || '[]');
                        currentEvents = Array.isArray(parsedEvents) ? parsedEvents.filter(event =>
                            event && typeof event === 'object') : [];
                    } catch (error) {
                        currentEvents = [];
                    }
                    // Handler kalender yang sudah ada tetap mengelola pembukaan modal.
                    // Terapkan mode setelah handler tersebut selesai merender.
                    detailModal.classList.toggle('is-event-day', isEventDay);
                    window.requestAnimationFrame(renderDetailMode);
                }, true);
            });
        });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('monthlyQuotaModal');
            const openButton = document.getElementById('openMonthlyQuotaModal');
            const closeButton = document.getElementById('closeMonthlyQuotaModal');
            const cancelButton = document.getElementById('cancelMonthlyQuota');

            if (!modal || !openButton) return;

            function openMonthlyQuotaModal() {
                modal.classList.add('is-visible');
                modal.setAttribute('aria-hidden', 'false');
                document.body.classList.add('regular-modal-open');

                const input = document.getElementById('monthlyQuotaPerSession');
                if (input) input.focus();
            }

            function closeMonthlyQuotaModal() {
                modal.classList.remove('is-visible');
                modal.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('regular-modal-open');
            }

            openButton.addEventListener('click', openMonthlyQuotaModal);
            closeButton?.addEventListener('click', closeMonthlyQuotaModal);
            cancelButton?.addEventListener('click', closeMonthlyQuotaModal);

            modal.addEventListener('click', function(event) {
                if (event.target === modal) closeMonthlyQuotaModal();
            });

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape' && modal.classList.contains('is-visible')) {
                    closeMonthlyQuotaModal();
                }
            });

            // Buka kembali popup jika validasi Laravel gagal.
            // Status error dibaca dari atribut HTML agar sintaks Blade tidak masuk ke JavaScript.
            const hasMonthlyQuotaErrors = modal.dataset.hasValidationErrors === '1';
            if (hasMonthlyQuotaErrors) openMonthlyQuotaModal();
        });
    </script>

@endsection
