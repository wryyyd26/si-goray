<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Support\PaymentMethodFormatter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingManagementController extends Controller
{
    private const PAID = [
        'SUCCESS', 'SETTLEMENT', 'PAID', 'BERHASIL',
    ];

    private const PENDING = [
        'PENDING', 'MENUNGGU',
    ];

    private const QR_ACTIVE = [
        'AKTIF', 'ACTIVE',
    ];

    private const QR_USED = [
        'USED', 'DIGUNAKAN', 'TERPAKAI',
    ];

    private const VALID_SCAN = [
        'BERHASIL', 'VALID', 'SUCCESS',
    ];

    /**
     * Batasi kolom relasi agar kolom sensitif (nik_enc, nik_hash,
     * tanggal_lahir_enc, snap_token, payload_signed, password) tidak
     * pernah ikut dimuat ke memori PHP.
     */
    private function safeRelations(): array
    {
        return [
            'user:id,no_hp_email',
            'identity:id,status_warga_kota',
            'regularSlot:id,tanggal,jam_mulai,jam_selesai',
            'eventSchedule:id,event_id,tanggal,jam_mulai,jam_selesai',
            'eventSchedule.event:id,nama_event',
            'tariff:id,nominal',
            'paymentTransactions:id,booking_id,kode_bayar,metode_pembayaran,nominal,status_pembayaran,created_at',
            'qrTickets:id,booking_id,status_qr,waktu_expired,regenerated_from_qr_id',
        ];
    }

    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:all,regular,event'],
            'payment_status' => [
                'nullable',
                'in:all,free,paid,pending,failed',
            ],
            'qr_status' => [
                'nullable',
                'in:all,active,used,none',
            ],
            'visit_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'type' => $request->query('type', 'all'),
            'payment_status' => $request->query('payment_status', 'all'),
            'qr_status' => $request->query('qr_status', 'all'),
            'visit_date' => $request->query('visit_date', ''),
        ];

        $query = Booking::query()->with($this->safeRelations());

        // PENCARIAN (mendukung ID booking, kode bayar, nama event, dan kontak)
        if ($filters['search'] !== '') {
            $like = '%' . $this->escapeLike($filters['search']) . '%';

            $query->where(function ($q) use ($like) {
                $q->where('id', 'like', $like)
                    ->orWhereHas('user', function ($user) use ($like) {
                        $user->where('no_hp_email', 'like', $like);
                    })
                    ->orWhereHas('paymentTransactions', function ($payment) use ($like) {
                        $payment->where('kode_bayar', 'like', $like);
                    })
                    ->orWhereHas('eventSchedule.event', function ($event) use ($like) {
                        $event->where('nama_event', 'like', $like);
                    });
            });
        }

        // JENIS BOOKING
        if ($filters['type'] !== 'all') {
            $type = $filters['type'] === 'regular'
                ? 'REGULER'
                : 'EVENT';

            $query->where('jenis_booking', $type);
        }

        // TANGGAL KUNJUNGAN
        if ($filters['visit_date'] !== '') {
            $date = $filters['visit_date'];

            $query->where(function ($q) use ($date) {
                $q->whereHas('regularSlot', function ($slot) use ($date) {
                    $slot->whereDate('tanggal', $date);
                })->orWhereHas('eventSchedule', function ($schedule) use ($date) {
                    $schedule->whereDate('tanggal', $date);
                });
            });
        }

        // STATUS PEMBAYARAN
        $payment = $filters['payment_status'];

        if ($payment === 'free') {
            $query->where('retribusi_diperlukan', false);
        } elseif ($payment === 'paid') {
            $query->where('retribusi_diperlukan', true)
                ->whereHas('paymentTransactions', function ($q) {
                    $q->whereIn('status_pembayaran', self::PAID);
                });
        } elseif ($payment === 'pending' || $payment === 'failed') {
            $query->where('retribusi_diperlukan', true)
                ->whereDoesntHave('paymentTransactions', function ($q) {
                    $q->whereIn('status_pembayaran', self::PAID);
                });

            if ($payment === 'pending') {
                $query->where(function ($q) {
                    $q->whereHas('paymentTransactions', function ($p) {
                        $p->whereIn('status_pembayaran', self::PENDING);
                    })->orWhereDoesntHave('paymentTransactions');
                });
            } else {
                $query->whereHas('paymentTransactions')
                    ->whereDoesntHave('paymentTransactions', function ($q) {
                        $q->whereIn('status_pembayaran', self::PENDING);
                    });
            }
        }

        // STATUS QR
        $qr = $filters['qr_status'];

        if ($qr === 'active') {
            $query->whereHas('qrTickets', function ($q) {
                $q->whereIn('status_qr', self::QR_ACTIVE);
            });
        } elseif ($qr === 'used') {
            $query->whereDoesntHave('qrTickets', function ($q) {
                $q->whereIn('status_qr', self::QR_ACTIVE);
            })->whereHas('qrTickets', function ($q) {
                $q->whereIn('status_qr', self::QR_USED);
            });
        } elseif ($qr === 'none') {
            $statuses = array_merge(
                self::QR_ACTIVE,
                self::QR_USED
            );

            $query->whereDoesntHave('qrTickets', function ($q) use ($statuses) {
                $q->whereIn('status_qr', $statuses);
            });
        }

        // AMBIL DATA ASLI, 15 PEMESANAN PER HALAMAN
        $bookings = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $bookings->getCollection()->transform(
            fn ($booking) => $this->formatBooking($booking)
        );

        // STATISTIK
        $statistics = [
            'total' => Booking::count(),
            'regular' => Booking::query()
                ->where('jenis_booking', 'REGULER')
                ->count(),
            'event' => Booking::query()
                ->where('jenis_booking', 'EVENT')
                ->count(),
            'paid' => Booking::query()
                ->where('retribusi_diperlukan', true)
                ->whereHas('paymentTransactions', function ($q) {
                    $q->whereIn('status_pembayaran', self::PAID);
                })
                ->count(),
        ];

        return view(
            'admin.booking.pemesanan',
            compact('bookings', 'statistics', 'filters')
        );
    }

    public function show(string $booking)
    {
        $record = Booking::with($this->safeRelations())
            ->findOrFail($booking);

        $details = $this->formatBooking($record);

        // Jangan membuka NIK atau data identitas terenkripsi.
        $details['nik_masked'] = 'Tidak ditampilkan';

        // RIWAYAT PEMBAYARAN
        $genericTxIds = $record->paymentTransactions
            ->filter(fn ($p) => PaymentMethodFormatter::isGeneric($p->metode_pembayaran))
            ->pluck('id')
            ->filter()
            ->values()
            ->all();

        $callbackMethods = [];
        if ($genericTxIds !== []) {
            $callbacks = DB::table('payment_gateway_callbacks')
                ->whereIn('transaction_id', $genericTxIds)
                ->where('signature_valid', true)
                ->orderByDesc('received_at')
                ->select(['transaction_id', 'raw_payload'])
                ->get();

            foreach ($callbacks as $cb) {
                if (isset($callbackMethods[$cb->transaction_id])) {
                    continue;
                }

                $payload = is_string($cb->raw_payload)
                    ? json_decode($cb->raw_payload, true)
                    : $cb->raw_payload;

                $extracted = PaymentMethodFormatter::extractFromGateway($payload);
                if ($extracted !== null) {
                    $callbackMethods[$cb->transaction_id] = $extracted;
                }
            }
        }

        $details['payment_transactions'] = $record
            ->paymentTransactions
            ->sortByDesc('created_at')
            ->values()
            ->map(function ($payment) use ($callbackMethods) {
                $status = strtoupper(
                    (string) $payment->status_pembayaran
                );

                $createdWib = $this->toWib($payment->created_at);

                $effectiveMethod = $payment->metode_pembayaran;
                if (PaymentMethodFormatter::isGeneric($effectiveMethod) && isset($callbackMethods[$payment->id])) {
                    $effectiveMethod = $callbackMethods[$payment->id];
                }

                return [
                    'id' => $payment->id,
                    'code' => $payment->kode_bayar,
                    'method' => PaymentMethodFormatter::label($effectiveMethod, $payment->status_pembayaran),
                    'amount' => (float) $payment->nominal,
                    'status' => in_array($status, self::PAID, true)
                        ? 'paid'
                        : (
                            in_array($status, self::PENDING, true)
                                ? 'pending'
                                : 'failed'
                        ),
                    'created_at_wib' => $createdWib
                        ? $createdWib->translatedFormat('d M Y, H:i') . ' WIB'
                        : '-',
                    'created_at_date' => $createdWib
                        ? $createdWib->translatedFormat('d M Y')
                        : '-',
                    'created_at_time' => $createdWib
                        ? $createdWib->format('H:i') . ' WIB'
                        : '',
                ];
            })
            ->all();

        // RIWAYAT QR (hanya ID record, bukan payload QR rahasia)
        $details['qr_tickets'] = $record->qrTickets
            ->map(function ($qr) {
                $status = strtoupper((string) $qr->status_qr);
                $expiredWib = $this->toWib($qr->waktu_expired);

                return [
                    'code' => $qr->id,
                    'code_short' => $this->shortUuid($qr->id),
                    'valid_until' => $expiredWib
                        ? $expiredWib->translatedFormat('d M Y, H:i') . ' WIB'
                        : '-',
                    'regenerated_from' => $qr->regenerated_from_qr_id,
                    'regenerated_from_short' => $qr->regenerated_from_qr_id
                        ? $this->shortUuid($qr->regenerated_from_qr_id)
                        : null,
                    'status' => in_array($status, self::QR_ACTIVE, true)
                        ? 'active'
                        : (
                            in_array($status, self::QR_USED, true)
                                ? 'used'
                                : 'invalid'
                        ),
                ];
            })->all();

        // RIWAYAT AKSES GERBANG (tampilkan nama petugas, bukan UUID mentah)
        $details['access_logs'] = DB::table('access_logs as a')
            ->join('qr_tickets as q', 'q.id', '=', 'a.qr_ticket_id')
            ->leftJoin('petugas_gerbang as pg', 'pg.id', '=', 'a.petugas_id')
            ->where('q.booking_id', $record->id)
            ->orderByDesc('a.waktu_scan')
            ->select([
                'a.waktu_scan',
                'a.hasil_validasi',
                'a.catatan',
                'a.petugas_id',
                'pg.nama as petugas_nama',
                'pg.username as petugas_username',
            ])
            ->get()
            ->map(function ($log) {
                $scannedWib = $this->toWib($log->waktu_scan);
                $resultUpper = strtoupper((string) $log->hasil_validasi);
                $isValid = in_array($resultUpper, self::VALID_SCAN, true);

                $officerLabel = $log->petugas_nama
                    ?: ($log->petugas_username
                        ?: ($log->petugas_id ? $this->shortUuid($log->petugas_id) : 'Tidak tercatat'));

                return [
                    'scanned_at' => $scannedWib
                        ? $scannedWib->translatedFormat('d M Y, H:i') . ' WIB'
                        : '-',
                    'officer' => $officerLabel,
                    'result' => $log->hasil_validasi ?: '-',
                    'note' => $log->catatan,
                    'is_valid' => $isValid,
                ];
            })
            ->all();

        return view('admin.booking.show', [
            'booking' => $details,
        ]);
    }

    private function formatBooking(Booking $booking): array
    {
        $transactions = $booking->paymentTransactions
            ->sortByDesc('created_at');

        $latest = $transactions->first();

        $hasPaid = $transactions->contains(
            fn ($p) => in_array(
                strtoupper((string) $p->status_pembayaran),
                self::PAID,
                true
            )
        );

        $hasPending = $transactions->contains(
            fn ($p) => in_array(
                strtoupper((string) $p->status_pembayaran),
                self::PENDING,
                true
            )
        );

        if (!$booking->retribusi_diperlukan) {
            $paymentStatus = 'free';
        } elseif ($hasPaid) {
            $paymentStatus = 'paid';
        } elseif ($hasPending || !$latest) {
            $paymentStatus = 'pending';
        } else {
            $paymentStatus = 'failed';
        }

        $hasActiveQr = $booking->qrTickets->contains(
            fn ($qr) => in_array(
                strtoupper((string) $qr->status_qr),
                self::QR_ACTIVE,
                true
            )
        );

        $hasUsedQr = $booking->qrTickets->contains(
            fn ($qr) => in_array(
                strtoupper((string) $qr->status_qr),
                self::QR_USED,
                true
            )
        );

        $qrStatus = $hasActiveQr
            ? 'active'
            : ($hasUsedQr ? 'used' : 'none');

        $isRegular = strtoupper(
            (string) $booking->jenis_booking
        ) === 'REGULER';

        $schedule = $isRegular
            ? $booking->regularSlot
            : $booking->eventSchedule;

        $title = $isRegular
            ? 'Tiket Reguler'
            : (
                $booking->eventSchedule?->event?->nama_event
                ?? 'Event'
            );

        $date = $schedule?->tanggal;
        $start = $schedule?->jam_mulai;
        $end = $schedule?->jam_selesai;

        $detail = $date
            ? Carbon::parse($date)->locale('id')->translatedFormat('d M Y')
            : 'Jadwal tidak tersedia';

        if ($start) {
            $detail .= ' · ' . substr((string) $start, 0, 5);

            if ($end) {
                $detail .= '–' . substr((string) $end, 0, 5);
            }

            $detail .= ' WIB';
        }

        $rawContact = $booking->user?->no_hp_email;
        $maskedContact = $this->maskContact($rawContact) ?? 'Pengguna tidak ditemukan';
        $userInitial = $rawContact
            ? strtoupper(mb_substr(trim($rawContact), 0, 1))
            : '?';

        $createdWib = $this->toWib($booking->created_at);

        $rawStatus = strtoupper((string) ($booking->status_booking ?? ''));
        [$bookingStatusLabel, $bookingStatusTone] = match ($rawStatus) {
            'CONFIRMED', 'AKTIF', 'SELESAI' => ['Terkonfirmasi', 'success'],
            'DRAFT', 'PENDING', 'MENUNGGU' => ['Menunggu Konfirmasi', 'warning'],
            'CANCELLED', 'CANCELED', 'DIBATALKAN' => ['Dibatalkan', 'danger'],
            'EXPIRED', 'KEDALUWARSA' => ['Kedaluwarsa', 'muted'],
            default => [$rawStatus ?: '-', 'muted'],
        };

        return [
            'booking_code' => $booking->id,
            'booking_short' => $this->shortUuid($booking->id),
            'booking_status_label' => $bookingStatusLabel,
            'booking_status_tone' => $bookingStatusTone,
            'created_at' => $booking->created_at,
            'created_at_date' => $createdWib?->translatedFormat('d M Y') ?? '-',
            'created_at_time' => $createdWib ? $createdWib->format('H:i') . ' WIB' : '',
            'created_at_full' => $createdWib
                ? $createdWib->translatedFormat('d F Y, H:i') . ' WIB'
                : '-',

            // Kontak selalu disamarkan baik di daftar maupun di detail untuk menjaga privasi.
            'user_name' => $maskedContact,
            'user_initial' => $userInitial,

            'is_warga_kota' => $booking->identity
                ? (bool) $booking->identity->status_warga_kota
                : null,

            'type' => $isRegular ? 'regular' : 'event',
            'schedule_title' => $title,
            'schedule_detail' => $detail,

            'payment_status' => $paymentStatus,
            'qr_status' => $qrStatus,

            'amount' => !$booking->retribusi_diperlukan
                ? 0.0
                : (float) (
                    $latest?->nominal
                    ?? $booking->tariff?->nominal
                    ?? 0
                ),
        ];
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    private function shortUuid(?string $uuid): string
    {
        if (!$uuid) {
            return '-';
        }

        return '#' . strtoupper(substr($uuid, 0, 8));
    }

    private function toWib(mixed $timestamp): ?Carbon
    {
        if (!$timestamp) {
            return null;
        }

        return Carbon::parse($timestamp)->timezone('Asia/Jakarta')->locale('id');
    }

    private function maskContact(?string $contact): ?string
    {
        $contact = trim((string) $contact);
        if ($contact === '') {
            return null;
        }

        if (str_contains($contact, '@')) {
            [$name, $domain] = explode('@', $contact, 2);
            $visible = mb_strlen($name) > 2 ? 2 : 1;

            return mb_substr($name, 0, $visible) . '***@' . $domain;
        }

        $len = mb_strlen($contact);
        if ($len >= 8) {
            return mb_substr($contact, 0, 4) . '****' . mb_substr($contact, -3);
        }

        if ($len >= 5) {
            return mb_substr($contact, 0, 2) . '***' . mb_substr($contact, -2);
        }

        return '***' . mb_substr($contact, -1);
    }
}
