{{-- Controller harus membatasi $pesanan berdasarkan user yang login. --}}
@php
    $ticketResolver = app(\App\Support\VisitorTicketStateResolver::class);
@endphp

@if ($pesanan->isEmpty())
    <div class="pesanan-empty">
        <div class="pesanan-empty-icon" aria-hidden="true">
            <span class="material-symbols-rounded">receipt_long</span>
        </div>
        <h3>Belum Ada Pesanan</h3>
        <p>Pesanan reguler atau event yang kamu buat nanti akan muncul di sini.</p>
        <a href="{{ route('home') }}" class="pesanan-home-button">
            <span class="material-symbols-rounded" aria-hidden="true">explore</span>
            Cari Kegiatan
        </a>
    </div>
@else
    <div class="pesanan-list">
        @foreach ($pesanan as $booking)
            @php
                $ticketState = $ticketResolver->resolve($booking);
                $jenis = $ticketState['jenis'];
                $cardTitle = $ticketState['is_event']
                    ? $ticketState['activity_title']
                    : 'Tiket Activity Reguler';

                $payment = $booking->paymentTransactions->sortByDesc('created_at')->first();
                $status = $ticketState['booking_status'];
                $canPay = $booking->retribusi_diperlukan && $status === 'DRAFT';
                $canQr = $ticketState['qr_usable'];
                $isUsed = $ticketState['is_used'];
                $isExpired = $ticketState['is_expired'];

                $statusClass = $isUsed
                    ? 'used'
                    : ($isExpired
                        ? 'expired'
                        : match ($status) {
                            'CONFIRMED' => 'confirmed',
                            'DRAFT' => 'draft',
                            'CANCELLED', 'CANCELED', 'EXPIRED', 'FAILED' => 'cancelled',
                            default => 'other',
                        });

                $statusLabel = $isUsed
                    ? 'Sudah Digunakan'
                    : ($isExpired ? 'Kedaluwarsa' : $ticketState['booking_status_label']);

                $paymentStatus = $payment?->status_pembayaran
                    ?? ($booking->retribusi_diperlukan ? 'Belum tercatat' : 'Gratis / Tidak diperlukan');
            @endphp

            <article class="pesanan-item">
                <div class="pesanan-item-top">
                    <div class="pesanan-item-icon {{ $isUsed ? 'is-used' : '' }}" aria-hidden="true">
                        <span class="material-symbols-rounded">
                            {{ $isUsed ? 'verified' : ($booking->regular_slot_id ? 'calendar_month' : 'local_activity') }}
                        </span>
                    </div>

                    <div class="pesanan-item-info">
                        <span class="pesanan-item-kicker">TIKET {{ strtoupper($jenis) }} · MAJA-TIX</span>
                        <h3>{{ $cardTitle }}</h3>
                        <p class="pesanan-item-date">
                            <span class="material-symbols-rounded" aria-hidden="true">schedule</span>
                            @if ($ticketState['schedule_date_label'] !== '-')
                                <span>{{ $ticketState['schedule_date_label'] }} &middot; {{ $ticketState['schedule_time_label'] }}</span>
                            @else
                                <time datetime="{{ $booking->created_at?->toIso8601String() }}">
                                    {{ $booking->created_at?->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }} WIB
                                </time>
                            @endif
                        </p>
                    </div>
                </div>

                <div class="pesanan-card-meta">
                    <span class="pesanan-status pesanan-status--{{ $statusClass }}">
                        {{ $statusLabel }}
                    </span>
                    <span class="pesanan-card-kind">{{ $jenis === 'Reguler' ? 'Jadwal reguler' : 'Tiket event' }}</span>
                </div>

                @if ($isUsed && $ticketState['scanned_at_label'])
                    <div class="pesanan-checkin-strip">
                        <span class="material-symbols-rounded" aria-hidden="true">check_circle</span>
                        <span>Check-in gerbang: <strong>{{ $ticketState['scanned_at_label'] }}</strong></span>
                    </div>
                @endif

                @if ($canQr || $isUsed || $canPay)
                    <div class="pesanan-quick-actions">
                        @if ($canQr)
                            <a class="pesanan-action"
                               href="{{ route('pengunjung.booking.ticket', ['booking' => $booking->id]) }}">
                                <span class="material-symbols-rounded" aria-hidden="true">qr_code_2</span>
                                Lihat QR Tiket
                            </a>
                        @elseif ($isUsed)
                            <a class="pesanan-action pesanan-action--secondary"
                               href="{{ route('pengunjung.booking.ticket', ['booking' => $booking->id]) }}">
                                <span class="material-symbols-rounded" aria-hidden="true">verified</span>
                                Lihat Bukti Check-in
                            </a>
                        @elseif ($canPay)
                            <a class="pesanan-action"
                               href="{{ route('booking.payment.show', ['booking' => $booking->id]) }}">
                                <span class="material-symbols-rounded" aria-hidden="true">payments</span>
                                Lanjut Pembayaran
                            </a>
                        @endif
                    </div>
                @endif

                <details class="pesanan-detail">
                    <summary>
                        <span class="pesanan-summary-left">
                            <span class="material-symbols-rounded" aria-hidden="true">info</span>
                            <span class="pesanan-summary-closed">Lihat Detail</span>
                            <span class="pesanan-summary-open">Tutup Detail</span>
                        </span>
                        <span class="material-symbols-rounded pesanan-chevron" aria-hidden="true">
                            keyboard_arrow_down
                        </span>
                    </summary>

                    <div class="pesanan-detail-body">
                        <dl class="pesanan-detail-grid">
                            <div class="pesanan-detail-full-width">
                                <dt>Nomor Booking</dt>
                                <dd class="pesanan-booking-id">{{ $booking->id }}</dd>
                            </div>
                            <div>
                                <dt>Jenis Kegiatan</dt>
                                <dd>{{ $jenis }}</dd>
                            </div>
                            <div>
                                <dt>Jadwal Kegiatan</dt>
                                <dd>{{ $ticketState['schedule_date_label'] }} ({{ $ticketState['schedule_time_label'] }})</dd>
                            </div>
                            <div>
                                <dt>Status Booking</dt>
                                <dd>{{ $ticketState['booking_status_label'] }}</dd>
                            </div>
                            <div>
                                <dt>Status Tiket QR</dt>
                                <dd>{{ $ticketState['ticket_status_label'] }}</dd>
                            </div>
                            @if ($isUsed && $ticketState['scanned_at_label'])
                                <div>
                                    <dt>Waktu Check-in</dt>
                                    <dd>{{ $ticketState['scanned_at_label'] }}</dd>
                                </div>
                            @endif
                            <div>
                                <dt>Status Pembayaran</dt>
                                <dd>{{ $paymentStatus }}</dd>
                            </div>
                            <div>
                                <dt>Dibuat Pada</dt>
                                <dd>{{ $booking->created_at?->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }} WIB</dd>
                            </div>
                        </dl>
                    </div>
                </details>
            </article>
        @endforeach
    </div>

    @if ($pesanan->hasPages())
        <nav class="pesanan-pagination" aria-label="Navigasi halaman pesanan">
            @if ($pesanan->previousPageUrl())
                <a href="{{ $pesanan->previousPageUrl() }}">
                    <span class="material-symbols-rounded" aria-hidden="true">chevron_left</span>
                    Sebelumnya
                </a>
            @endif
            <span class="pesanan-pagination-label">
                Halaman {{ $pesanan->currentPage() }} dari {{ $pesanan->lastPage() }}
            </span>
            @if ($pesanan->nextPageUrl())
                <a href="{{ $pesanan->nextPageUrl() }}">
                    Selanjutnya
                    <span class="material-symbols-rounded" aria-hidden="true">chevron_right</span>
                </a>
            @endif
        </nav>
    @endif
@endif
