{{-- Controller harus membatasi $pesanan berdasarkan user yang login. --}}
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
                $jenis = $booking->regular_slot_id
                    ? 'Reguler'
                    : ($booking->event_schedule_id ? 'Event' : (string) $booking->jenis_booking);

                $payment = $booking->paymentTransactions->sortByDesc('created_at')->first();
                $activeQr = $booking->qrTickets->firstWhere('status_qr', 'AKTIF');
                $status = (string) $booking->status_booking;
                $canPay = $booking->retribusi_diperlukan && $status === 'DRAFT';
                $canQr = $activeQr !== null && $status === 'CONFIRMED';

                $statusClass = match ($status) {
                    'CONFIRMED' => 'confirmed',
                    'DRAFT' => 'draft',
                    'CANCELLED', 'CANCELED', 'EXPIRED', 'FAILED' => 'cancelled',
                    default => 'other',
                };
                $statusLabel = match ($status) {
                    'CONFIRMED' => 'Terkonfirmasi',
                    'DRAFT' => 'Menunggu',
                    'CANCELLED', 'CANCELED' => 'Dibatalkan',
                    'EXPIRED' => 'Kedaluwarsa',
                    'FAILED' => 'Gagal',
                    default => ucwords(strtolower(str_replace('_', ' ', $status))),
                };
                $paymentStatus = $payment?->status_pembayaran
                    ?? ($booking->retribusi_diperlukan ? 'Belum tercatat' : 'Tidak diperlukan');
            @endphp

            <article class="pesanan-item">
                <div class="pesanan-item-top">
                    <div class="pesanan-item-icon" aria-hidden="true">
                        <span class="material-symbols-rounded">
                            {{ $booking->regular_slot_id ? 'calendar_month' : 'local_activity' }}
                        </span>
                    </div>

                    <div class="pesanan-item-info">
                        <span class="pesanan-item-kicker">TIKET MAJA-TIX</span>
                        <h3>Pesanan {{ $jenis }}</h3>
                        <p class="pesanan-item-date">
                            <span class="material-symbols-rounded" aria-hidden="true">schedule</span>
                            <time datetime="{{ $booking->created_at?->toIso8601String() }}">
                                {{ $booking->created_at?->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '-' }}
                            </time>
                        </p>
                    </div>
                </div>

                <div class="pesanan-card-meta">
                    <span class="pesanan-status pesanan-status--{{ $statusClass }}">
                        {{ $statusLabel }}
                    </span>
                    <span class="pesanan-card-kind">{{ $jenis === 'Reguler' ? 'Jadwal reguler' : 'Tiket kegiatan' }}</span>
                </div>

                @if ($canQr || $canPay)
                    <div class="pesanan-quick-actions">
                        @if ($canQr)
                            <a class="pesanan-action"
                            href="{{ $booking->regular_slot_id
                                ? route('pengunjung.booking.ticket', ['booking' => $booking->id])
                                : route('pengunjung.booking.ticket', ['booking' => $booking->id]) }}"
                            target="" rel="noopener noreferrer">
                                <span class="material-symbols-rounded" aria-hidden="true">qr_code_2</span>
                                Lihat QR Tiket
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
                                <dt>Status Booking</dt>
                                <dd>{{ $statusLabel }}</dd>
                            </div>
                            <div>
                                <dt>Status Pembayaran</dt>
                                <dd>{{ $paymentStatus }}</dd>
                            </div>
                            <div>
                                <dt>Dibuat Pada</dt>
                                <dd>{{ $booking->created_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }}</dd>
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
