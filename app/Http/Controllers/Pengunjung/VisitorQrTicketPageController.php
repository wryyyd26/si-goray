<?php

namespace App\Http\Controllers\Pengunjung;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VisitorQrTicketPageController extends Controller
{
    public function show(Request $request, Booking $booking)
    {
        $user = Auth::guard('web')->user();

        if (!$user) {
            return redirect()->route('pengunjung.login', [
                'next' => '/' . ltrim($request->path(), '/'),
            ]);
        }

        // Halaman tiket hanya boleh diakses pemilik booking.
        abort_unless((string) $booking->user_id === (string) $user->getAuthIdentifier(), 404);

        $ticket = $booking->activeQrTicket;
        $isRegular = $booking->regular_slot_id !== null;
        $isEvent = $booking->event_schedule_id !== null;

        $qrUsable = ($isRegular || $isEvent)
            && $booking->status_booking === 'CONFIRMED'
            && $ticket !== null
            && $ticket->status_qr === 'AKTIF'
            && $ticket->waktu_expired?->isFuture() === true;

        $qrImageUrl = null;

        if ($qrUsable) {
            $qrImageUrl = $isRegular
                ? route('reguler.booking.qr-image', ['booking' => $booking->id])
                : route('events.booking.qr-image', ['booking' => $booking->id]);
        }

        return response()->view('pengunjung.pesanan.qr-ticket', [
            'booking' => $booking,
            'ticket' => $ticket,
            'qrUsable' => $qrUsable,
            'qrImageUrl' => $qrImageUrl,
            'jenis' => $isRegular ? 'Reguler' : 'Event',
        ])->header('Cache-Control', 'private, no-store, max-age=0');
    }
}
