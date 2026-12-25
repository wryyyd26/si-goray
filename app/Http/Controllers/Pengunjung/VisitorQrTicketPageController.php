<?php

namespace App\Http\Controllers\Pengunjung;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Support\VisitorTicketStateResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VisitorQrTicketPageController extends Controller
{
    public function show(
        Request $request,
        Booking $booking,
        VisitorTicketStateResolver $resolver
    ) {
        $user = Auth::guard('web')->user();

        if (!$user) {
            return redirect()->route('pengunjung.login', [
                'next' => '/' . ltrim($request->path(), '/'),
            ]);
        }

        // Halaman tiket hanya boleh diakses pemilik booking.
        abort_unless((string) $booking->user_id === (string) $user->getAuthIdentifier(), 404);

        $booking->load(['qrTickets.accessLogs', 'regularSlot', 'eventSchedule.event']);

        $ticketState = $resolver->resolve($booking);
        $qrUsable = $ticketState['qr_usable'];
        $qrImageUrl = null;

        if ($qrUsable) {
            $qrImageUrl = $ticketState['is_regular']
                ? route('reguler.booking.qr-image', ['booking' => $booking->id])
                : route('events.booking.qr-image', ['booking' => $booking->id]);
        }

        return response()->view('pengunjung.pesanan.qr-ticket', [
            'booking' => $booking,
            'ticket' => $ticketState['ticket'],
            'ticketState' => $ticketState,
            'qrUsable' => $qrUsable,
            'qrImageUrl' => $qrImageUrl,
            'jenis' => $ticketState['jenis'],
        ])->header('Cache-Control', 'private, no-store, max-age=0');
    }

    /**
     * Endpoint ringan untuk memantau perubahan status QR (AKTIF -> SUDAH_DIPAKAI)
     * secara otomatis ketika petugas gerbang memindai tiket pengunjung.
     */
    public function status(
        Request $request,
        Booking $booking,
        VisitorTicketStateResolver $resolver
    ): JsonResponse {
        $user = Auth::guard('web')->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401)->header('Cache-Control', 'private, no-store, max-age=0');
        }

        abort_unless((string) $booking->user_id === (string) $user->getAuthIdentifier(), 404);

        $booking->load(['qrTickets.accessLogs', 'regularSlot', 'eventSchedule.event']);
        $ticketState = $resolver->resolve($booking);

        return response()->json([
            'state' => $ticketState['state'],
            'qr_usable' => $ticketState['qr_usable'],
            'is_used' => $ticketState['is_used'],
            'is_expired' => $ticketState['is_expired'],
            'booking_status' => $ticketState['booking_status'],
            'booking_status_label' => $ticketState['booking_status_label'],
            'ticket_status_label' => $ticketState['ticket_status_label'],
            'scanned_at_iso' => $ticketState['scanned_at_iso'],
            'scanned_at_label' => $ticketState['scanned_at_label'],
            'expires_at_label' => $ticketState['expires_at_label'],
        ])->header('Cache-Control', 'private, no-store, max-age=0');
    }
}
