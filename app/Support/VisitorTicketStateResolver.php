<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\QrTicket;
use Illuminate\Support\Carbon;

class VisitorTicketStateResolver
{
    private const TIMEZONE = 'Asia/Jakarta';

    /**
     * Memetakan kondisi tiket QR pengunjung (active / used / expired / inactive)
     * beserta label waktu berbahasa Indonesia (WIB) untuk seluruh halaman pengunjung.
     *
     * @return array{
     *     state: string,
     *     qr_usable: bool,
     *     is_used: bool,
     *     is_expired: bool,
     *     is_regular: bool,
     *     is_event: bool,
     *     jenis: string,
     *     activity_title: string,
     *     booking_status: string,
     *     booking_status_label: string,
     *     ticket_status_label: string,
     *     ticket: ?QrTicket,
     *     schedule_date_label: string,
     *     schedule_time_label: string,
     *     expires_at_label: ?string,
     *     scanned_at_iso: ?string,
     *     scanned_at_label: ?string,
     * }
     */
    public function resolve(Booking $booking): array
    {
        $isRegular = $booking->regular_slot_id !== null || $booking->jenis_booking === 'REGULER';
        $isEvent = $booking->event_schedule_id !== null || $booking->jenis_booking === 'EVENT';
        $jenis = $isRegular ? 'Reguler' : ($isEvent ? 'Event' : (string) $booking->jenis_booking);

        $tickets = $booking->relationLoaded('qrTickets')
            ? $booking->qrTickets
            : $booking->qrTickets()->with('accessLogs')->get();

        $sortedTickets = $tickets->sortByDesc(function (QrTicket $item): string {
            $issued = $item->waktu_terbit?->format('Y-m-d H:i:s') ?? '0000-00-00 00:00:00';
            return $issued . '|' . (string) $item->id;
        })->values();

        // Cari tiket yang sudah berhasil dipindai di gerbang (SUDAH_DIPAKAI atau punya AccessLog BERHASIL).
        $usedTicket = $sortedTickets->first(function (QrTicket $item): bool {
            if ($item->status_qr === 'SUDAH_DIPAKAI') {
                return true;
            }

            $logs = $item->relationLoaded('accessLogs')
                ? $item->accessLogs
                : $item->accessLogs()->get();

            return $logs->contains(fn ($log) => $log->hasil_validasi === 'BERHASIL');
        });

        $activeTicket = $sortedTickets->first(fn (QrTicket $item): bool => $item->status_qr === 'AKTIF');
        $latestTicket = $sortedTickets->first();

        $bookingStatus = (string) $booking->status_booking;
        $isConfirmed = $bookingStatus === 'CONFIRMED';

        $scannedAt = null;
        if ($usedTicket !== null) {
            $logs = $usedTicket->relationLoaded('accessLogs')
                ? $usedTicket->accessLogs
                : $usedTicket->accessLogs()->get();

            $successLog = $logs
                ->filter(fn ($log) => $log->hasil_validasi === 'BERHASIL')
                ->sortByDesc(fn ($log) => $log->waktu_scan?->timestamp ?? 0)
                ->first();

            $scannedAt = $successLog?->waktu_scan?->copy()->timezone(self::TIMEZONE);
        }

        if ($usedTicket !== null) {
            $state = 'used';
            $selectedTicket = $usedTicket;
        } elseif (
            ($isRegular || $isEvent)
            && $isConfirmed
            && $activeTicket !== null
            && $activeTicket->waktu_expired?->isFuture() === true
        ) {
            $state = 'active';
            $selectedTicket = $activeTicket;
        } elseif (
            $isConfirmed
            && $latestTicket !== null
            && ($latestTicket->waktu_expired?->isPast() === true || $latestTicket->status_qr === 'INVALID')
        ) {
            $state = 'expired';
            $selectedTicket = $latestTicket;
        } else {
            $state = 'inactive';
            $selectedTicket = $activeTicket ?? $latestTicket;
        }

        $bookingStatusLabel = match ($bookingStatus) {
            'CONFIRMED' => 'Terkonfirmasi',
            'DRAFT' => 'Menunggu Konfirmasi',
            'CANCELLED', 'CANCELED' => 'Dibatalkan',
            'EXPIRED' => 'Kedaluwarsa',
            'FAILED' => 'Gagal',
            default => ucwords(strtolower(str_replace('_', ' ', $bookingStatus))),
        };

        $ticketStatusLabel = match ($state) {
            'active' => 'Siap Dipindai',
            'used' => 'Sudah Digunakan',
            'expired' => 'Kedaluwarsa',
            default => 'Tidak Aktif',
        };

        $scheduleDateRaw = $isRegular
            ? $booking->regularSlot?->tanggal
            : $booking->eventSchedule?->tanggal;
        $startRaw = $isRegular
            ? $booking->regularSlot?->jam_mulai
            : $booking->eventSchedule?->jam_mulai;
        $endRaw = $isRegular
            ? $booking->regularSlot?->jam_selesai
            : $booking->eventSchedule?->jam_selesai;

        $scheduleDateLabel = '-';
        if ($scheduleDateRaw !== null && $scheduleDateRaw !== '') {
            try {
                $scheduleDateLabel = Carbon::parse($scheduleDateRaw)
                    ->locale('id')
                    ->translatedFormat('d M Y');
            } catch (\Throwable) {
                $scheduleDateLabel = (string) $scheduleDateRaw;
            }
        }

        $startLabel = $startRaw ? substr((string) $startRaw, 0, 5) : null;
        $endLabel = $endRaw ? substr((string) $endRaw, 0, 5) : null;
        $scheduleTimeLabel = $startLabel
            ? ($endLabel ? "{$startLabel}–{$endLabel} WIB" : "{$startLabel} WIB")
            : '-';

        $activityTitle = $isEvent
            ? (string) ($booking->eventSchedule?->event?->nama_event ?? 'Event GOR')
            : 'Activity Reguler';

        $expiresAtLabel = $selectedTicket?->waktu_expired
            ? $selectedTicket->waktu_expired->copy()->timezone(self::TIMEZONE)->locale('id')->translatedFormat('d M Y, H:i') . ' WIB'
            : null;

        $scannedAtLabel = $scannedAt
            ? $scannedAt->locale('id')->translatedFormat('d M Y, H:i') . ' WIB'
            : null;

        return [
            'state' => $state,
            'qr_usable' => $state === 'active',
            'is_used' => $state === 'used',
            'is_expired' => $state === 'expired',
            'is_regular' => $isRegular,
            'is_event' => $isEvent,
            'jenis' => $jenis,
            'activity_title' => $activityTitle,
            'booking_status' => $bookingStatus,
            'booking_status_label' => $bookingStatusLabel,
            'ticket_status_label' => $ticketStatusLabel,
            'ticket' => $selectedTicket,
            'schedule_date_label' => $scheduleDateLabel,
            'schedule_time_label' => $scheduleTimeLabel,
            'expires_at_label' => $expiresAtLabel,
            'scanned_at_iso' => $scannedAt?->toIso8601String(),
            'scanned_at_label' => $scannedAtLabel,
        ];
    }
}
