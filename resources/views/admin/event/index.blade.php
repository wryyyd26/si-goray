@extends('layouts.admin')

@section('title', 'Tiket Event')
@section('page', 'Tiket Event')

@section('content')
    <div class="event-page">

        {{-- Header --}}
        <div class="event-page-header">
            <div>
                <h1>Kelola Event</h1>
                <p>Kelola informasi, jadwal, dan tarif tiket event GOR.</p>
            </div>

            <a href="{{ route('admin.events.create') }}" class="event-btn event-btn-primary">
                <span class="material-symbols-rounded">add</span>
                Tambah Event
            </a>
        </div>
        {{-- Notifikasi sukses --}}
        @if (session('success'))
            <div class="event-alert-success">
                <span class="material-symbols-rounded">check_circle</span>
                <div>{{ session('success') }}</div>
            </div>
        @endif

        {{-- Notifikasi gagal (misalnya hapus event yang sudah ada booking) --}}
        @if (session('error'))
            <div class="event-alert-error">
                <span class="material-symbols-rounded">error</span>
                <div>{{ session('error') }}</div>
            </div>
        @endif

        {{-- Notifikasi validasi --}}
        @if ($errors->any())
            <div class="event-alert-error">
                <span class="material-symbols-rounded">error</span>
                <div>
                    <strong>Data belum valid.</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        {{-- Informasi tarif --}}
        <div class="event-info-notice">
            <span class="material-symbols-rounded">info</span>
            <div>
                <strong>Informasi Tarif Event</strong>
                <p>
                    Admin dapat mengatur tarif khusus Warga Kota Mojokerto untuk setiap event — baik
                    <strong>Gratis (Rp 0)</strong> maupun <strong>Berbayar dengan potongan harga</strong>
                    dari tarif Non-Warga.
                </p>
            </div>
        </div>

        {{-- Ringkasan Statistik Event --}}
        <div class="event-summary-grid">
            <div class="event-summary-card">
                <div class="event-summary-content">
                    <h2>Total Event</h2>
                    <strong>{{ $totalEvents }}</strong>
                    <p>Seluruh event terdaftar</p>
                </div>
                <div class="event-summary-icon summary-icon-red">
                    <span class="material-symbols-rounded">event</span>
                </div>
            </div>

            <div class="event-summary-card">
                <div class="event-summary-content">
                    <h2>Event Aktif</h2>
                    <strong> {{ $totalActiveEvents }} </strong>
                    <p>Event berstatus aktif</p>
                </div>
                <div class="event-summary-icon summary-icon-green">
                    <span class="material-symbols-rounded">event_available</span>
                </div>
            </div>

            <div class="event-summary-card">
                <div class="event-summary-content">
                    <h2>Event Mendatang</h2>
                    <strong>{{ $totalUpcomingEvents }}</strong>
                    <p>Event yang akan berlangsung</p>
                </div>
                <div class="event-summary-icon summary-icon-yellow">
                    <span class="material-symbols-rounded">upcoming</span>
                </div>
            </div>

            <div class="event-summary-card">
                <div class="event-summary-content">
                    <h2>Total Tiket Terjual</h2>
                    <strong>{{ number_format($totalTicketsSold, 0, ',', '.') }}</strong>
                    <p>Akumulasi tiket terjual</p>
                </div>
                <div class="event-summary-icon summary-icon-blue">
                    <span class="material-symbols-rounded">confirmation_number</span>
                </div>
            </div>
        </div>


        {{-- =========================================
    FILTER KATEGORI EVENT
========================================== --}}

        @php
            $activeCategory = request('category', '');

            $categories = [
                '' => [
                    'label' => 'Semua',
                    'icon' => 'apps',
                ],
                'sport' => [
                    'label' => 'Sport',
                    'icon' => 'sports_soccer',
                ],
                'seni' => [
                    'label' => 'Seni',
                    'icon' => 'palette',
                ],
                'hiburan' => [
                    'label' => 'Hiburan',
                    'icon' => 'celebration',
                ],
                'event' => [
                    'label' => 'Event',
                    'icon' => 'calendar_month',
                ],
            ];

            $eventCollection = collect($events);
        @endphp

        <div class="event-category-tabs">

            @foreach ($categories as $value => $category)
                @php
                    $isActive = $activeCategory === $value;

                    $count =
                        $value === ''
                            ? $totalEvents
                            : $categoryCounts[$value] ?? $eventCollection->where('category', $value)->count();
                @endphp

                <a href="{{ route(
                    'admin.events.index',
                    array_filter(
                        [
                            'category' => $value,
                            'search' => $search,
                        ],
                        fn($item) => $item !== null && $item !== '',
                    ),
                ) }}"
                    class="event-category-tab {{ $isActive ? 'is-active' : '' }}"
                    @if ($isActive) aria-current="page" @endif>

                    <span class="material-symbols-rounded event-category-tab-icon">
                        {{ $category['icon'] }}
                    </span>

                    <span class="event-category-tab-label">
                        {{ $category['label'] }}
                    </span>

                    <span class="event-category-tab-count">
                        {{ $count }}
                    </span>

                </a>
            @endforeach

        </div>


        {{-- Pagination: gunakan paginator backend jika tersedia. --}}
        @php
            if ($events instanceof \Illuminate\Pagination\LengthAwarePaginator) {
                $eventPages = $events->withQueryString();
            } else {
                $perPage = 5;
                $page = max(
                    1,
                    min(
                        \Illuminate\Pagination\Paginator::resolveCurrentPage(),
                        (int) ceil($eventCollection->count() / $perPage) ?: 1,
                    ),
                );
                $eventPages = new \Illuminate\Pagination\LengthAwarePaginator(
                    $eventCollection->forPage($page, $perPage)->values(),
                    $eventCollection->count(),
                    $perPage,
                    $page,
                    ['path' => request()->url(), 'query' => request()->except('page')],
                );
            }
            $currentPage = $eventPages->currentPage();
            $lastPage = $eventPages->lastPage();
            $pageNumbers = collect([1, $currentPage - 1, $currentPage, $currentPage + 1, $lastPage])
                ->filter(fn($page) => $page >= 1 && $page <= $lastPage)
                ->unique()
                ->sort()
                ->values();
        @endphp

        {{-- Daftar event --}}
        <div class="event-list-card">

            <div class="event-list-header">
                <div>
                    <h2>Daftar Event</h2>
                    <p>Informasi event, jadwal, tarif, dan tiket terjual.</p>
                </div>

                <form method="GET" action="{{ route('admin.events.index') }}" class="event-search-form">

                    {{-- Pertahankan kategori aktif --}}
                    <input type="hidden" name="category" value="{{ request('category', '') }}">

                    {{-- Input pencarian --}}
                    <input type="search" name="search" value="{{ $search }}"
                        placeholder="Cari nama atau deskripsi event..." aria-label="Cari event">

                    {{-- Tombol pencarian --}}
                    <div class="event-search-actions">

                        <button type="submit" class="event-btn event-btn-secondary">

                            <span class="material-symbols-rounded">
                                search
                            </span>

                            Cari
                        </button>

                        @if ($search !== '' || request()->filled('category'))
                            <a href="{{ route(
                                'admin.events.index',
                                array_filter([
                                    'category' => request('category'),
                                ]),
                            ) }}"
                                class="event-btn event-btn-secondary">
                                Reset
                            </a>
                        @endif

                    </div>

                </form>
            </div>

            <div class="event-table-wrapper">
                <table class="event-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Event</th>
                            <th>Kategori</th>
                            <th>Jadwal</th>
                            <th>Tarif</th>
                            <th>Kuota Tiket</th>
                            <th>Tiket Terjual</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($eventPages as $event)
                            <tr>
                                {{-- Nomor --}}
                                <td>{{ $eventPages->firstItem() + $loop->index }}</td>

                                {{-- Informasi event --}}
                                <td>
                                    <div class="event-identity">
                                        @if (!empty($event['poster']))
                                            <img src="{{ asset('storage/' . $event['poster']) }}"
                                                alt="Poster {{ $event['name'] }}" class="event-poster-thumb">
                                        @else
                                            <div class="event-poster-placeholder">
                                                <span class="material-symbols-rounded">
                                                    image
                                                </span>
                                            </div>
                                        @endif

                                        <div>
                                            <strong>{{ $event['name'] }}</strong>
                                            <p>
                                                {{ $event['description'] ?: 'Tidak ada deskripsi.' }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                {{-- Kategori Event --}}
                                <td>
                                    @php
                                        $category = $event['category'] ?? '';

                                        $categoryLabel = match ($category) {
                                            'sport' => 'Sport',
                                            'seni' => 'Seni',
                                            'hiburan' => 'Hiburan',
                                            'event' => 'Event',
                                            default => 'Belum dikategorikan',
                                        };

                                        $categoryClass = match ($category) {
                                            'sport' => 'event-category-sport',
                                            'seni' => 'event-category-seni',
                                            'hiburan' => 'event-category-hiburan',
                                            'event' => 'event-category-general',
                                            default => 'event-category-unknown',
                                        };
                                    @endphp

                                    <span class="event-category {{ $categoryClass }}">
                                        {{ $categoryLabel }}
                                    </span>
                                </td>

                                {{-- Jadwal --}}
                                <td>
                                    <div class="event-schedule">
                                        <strong>
                                            {{ \Carbon\Carbon::parse($event['date'])->translatedFormat('d M Y') }}
                                        </strong>

                                        <span>
                                            {{ $event['start_time'] }}–{{ $event['end_time'] }} WIB
                                        </span>
                                    </div>
                                </td>

                                {{-- Tarif --}}
                                <td>
                                    @php
                                        $wargaNominal = (int) ($event['warga_tariff'] ?? 0);
                                        $nonWargaNominal = (int) ($event['tariff'] ?? 0);
                                        $discountPct = (int) ($event['warga_discount_percent'] ?? 0);
                                    @endphp

                                    <div class="event-tariff-info">
                                        <div>
                                            <span>Warga Kota</span>
                                            @if ($wargaNominal <= 0)
                                                <strong class="tariff-free">Gratis</strong>
                                            @else
                                                <div class="event-tariff-discount-row">
                                                    <strong class="tariff-discount">
                                                        Rp {{ number_format($wargaNominal, 0, ',', '.') }}
                                                    </strong>
                                                    @if ($discountPct > 0)
                                                        <span class="tariff-discount-badge">-{{ $discountPct }}%</span>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>

                                        <div>
                                            <span>Non-Warga</span>
                                            <strong>
                                                @if ($nonWargaNominal <= 0)
                                                    Gratis
                                                @else
                                                    Rp {{ number_format($nonWargaNominal, 0, ',', '.') }}
                                                @endif
                                            </strong>
                                        </div>
                                    </div>
                                </td>

                                {{-- Kuota tiket --}}
                                <td>
                                    @php
                                        $quota = isset($event['quota']) ? (int) $event['quota'] : null;

                                        $sold = (int) ($event['sold'] ?? 0);
                                    @endphp

                                    <div class="event-quota-info">
                                        @if ($quota !== null)
                                            <strong>
                                                {{ number_format($quota, 0, ',', '.') }}
                                            </strong>

                                            <span>
                                                {{ number_format(max(0, $quota - $sold), 0, ',', '.') }}
                                                tersedia
                                            </span>
                                        @else
                                            <span class="event-sold-label">
                                                Ditentukan sistem
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Tiket terjual --}}
                                <td>
                                    <strong>
                                        {{ number_format((int) ($event['sold'] ?? 0), 0, ',', '.') }}
                                    </strong>
                                    <span class="event-sold-label">tiket</span>
                                </td>

                                {{-- Status --}}
                                <td>
                                    @php
                                        $statusClass = match ($event['status'] ?? '') {
                                            'Aktif' => 'event-status-active',
                                            'Mendatang' => 'event-status-upcoming',
                                            default => 'event-status-inactive',
                                        };
                                    @endphp

                                    <span class="event-status {{ $statusClass }}">
                                        {{ $event['status'] ?? 'Tidak diketahui' }}
                                    </span>
                                </td>

                                {{-- Aksi --}}
                                <td>
                                    <div class="event-row-actions">
                                        <a href="{{ route('admin.events.edit', $event['id']) }}" class="event-action-link"
                                            aria-label="Atur event {{ $event['name'] }}">
                                            <span class="material-symbols-rounded">tune</span>
                                            Atur
                                        </a>

                                        <form method="POST" action="{{ route('admin.events.destroy', $event['id']) }}"
                                            class="event-delete-form js-event-delete-form"
                                            data-event-name="{{ $event['name'] }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="event-action-delete"
                                                aria-label="Hapus event {{ $event['name'] }}" title="Hapus event">
                                                <span class="material-symbols-rounded">delete</span>
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="event-empty-cell">
                                    <div class="event-empty-state">
                                        <div class="event-empty-icon">
                                            <span class="material-symbols-rounded">
                                                event_busy
                                            </span>
                                        </div>

                                        <h3>Event tidak ditemukan</h3>

                                        <p>
                                            @if ($search !== '')
                                                Tidak ada event yang cocok dengan
                                                pencarian <strong>"{{ $search }}"</strong>.
                                            @else
                                                Belum ada event yang tersedia.
                                            @endif
                                        </p>

                                        @if ($search !== '')
                                            <a href="{{ route('admin.events.index') }}" class="event-empty-reset">
                                                <span class="material-symbols-rounded">
                                                    restart_alt
                                                </span>
                                                <span>Reset Pencarian</span>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>


            {{-- Footer tabel dan pagination --}}
            <div class="event-list-footer">
                <div class="event-list-footer-info">
                    <span class="event-list-footer-label">Data Event</span>
                    <span class="event-list-footer-count">
                        Menampilkan
                        <strong>{{ $eventPages->firstItem() ?? 0 }}–{{ $eventPages->lastItem() ?? 0 }}</strong>
                        dari <strong>{{ $eventPages->total() }}</strong> event
                    </span>
                </div>

                <nav class="event-pagination" aria-label="Navigasi halaman event">
                    @if ($eventPages->onFirstPage())
                        <span class="event-page-link is-disabled" aria-disabled="true" aria-label="Halaman sebelumnya">
                            <span class="material-symbols-rounded" aria-hidden="true">chevron_left</span>
                        </span>
                    @else
                        <a class="event-page-link" href="{{ $eventPages->previousPageUrl() }}" rel="prev"
                            aria-label="Halaman sebelumnya">
                            <span class="material-symbols-rounded" aria-hidden="true">chevron_left</span>
                        </a>
                    @endif

                    @foreach ($pageNumbers as $number)
                        @if (!$loop->first && $number - $pageNumbers[$loop->index - 1] > 1)
                            <span class="event-page-ellipsis" aria-hidden="true">…</span>
                        @endif
                        @if ($number === $currentPage)
                            <span class="event-page-link is-active" aria-current="page"
                                aria-label="Halaman {{ $number }}">{{ $number }}</span>
                        @else
                            <a class="event-page-link" href="{{ $eventPages->url($number) }}"
                                aria-label="Halaman {{ $number }}">{{ $number }}</a>
                        @endif
                    @endforeach

                    @if ($eventPages->hasMorePages())
                        <a class="event-page-link" href="{{ $eventPages->nextPageUrl() }}" rel="next"
                            aria-label="Halaman berikutnya">
                            <span class="material-symbols-rounded" aria-hidden="true">chevron_right</span>
                        </a>
                    @else
                        <span class="event-page-link is-disabled" aria-disabled="true" aria-label="Halaman berikutnya">
                            <span class="material-symbols-rounded" aria-hidden="true">chevron_right</span>
                        </span>
                    @endif
                </nav>
            </div>

        </div>
    </div>

    {{-- Modal konfirmasi hapus event --}}
    <div class="event-modal" id="eventDeleteModal" hidden role="dialog" aria-modal="true"
        aria-labelledby="eventDeleteTitle" aria-describedby="eventDeleteDesc">
        <div class="event-modal-backdrop" data-event-delete-cancel></div>

        <div class="event-modal-box">
            <div class="event-modal-icon">
                <span class="material-symbols-rounded">delete_forever</span>
            </div>

            <h3 id="eventDeleteTitle">Hapus Event?</h3>

            <p id="eventDeleteDesc">
                Event <strong data-event-delete-name></strong> beserta jadwal, tarif,
                dan posternya akan dihapus permanen.
            </p>

            <div class="event-modal-note">
                <span class="material-symbols-rounded">info</span>
                <span>Event yang sudah memiliki booking tidak dapat dihapus.</span>
            </div>

            <div class="event-modal-actions">
                <button type="button" class="event-modal-btn event-modal-btn-cancel" data-event-delete-cancel>
                    Batal
                </button>
                <button type="button" class="event-modal-btn event-modal-btn-danger" data-event-delete-confirm>
                    <span class="material-symbols-rounded">delete</span>
                    <span data-event-delete-label>Ya, Hapus</span>
                </button>
            </div>
        </div>
    </div>
@endsection
