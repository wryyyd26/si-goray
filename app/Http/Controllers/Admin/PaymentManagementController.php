<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PaymentMethodFormatter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentManagementController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:50'],
            'method' => ['nullable', 'string', 'max:100'],
        ]);

        $filters = array_merge([
            'search' => '',
            'status' => '',
            'method' => '',
        ], $filters);

        $query = DB::table('payment_transactions as pt')
            ->leftJoin('bookings as b', 'b.id', '=', 'pt.booking_id')
            ->leftJoin('users as u', 'u.id', '=', 'b.user_id')
            ->leftJoin('identities as i', 'i.id', '=', 'b.identity_id')
            ->leftJoin('event_schedules as es', 'es.id', '=', 'b.event_schedule_id')
            ->leftJoin('events as e', 'e.id', '=', 'es.event_id')
            ->select([
                'pt.id',
                'pt.booking_id',
                'pt.kode_bayar',
                'pt.metode_pembayaran',
                'pt.nominal',
                'pt.status_pembayaran',
                'pt.jumlah_retry',
                'pt.referensi_gateway',
                'pt.expired_at',
                'pt.created_at',
                'b.jenis_booking',
                'b.status_booking',
                'u.no_hp_email as visitor_contact',
                'i.status_warga_kota',
                'e.nama_event',
            ]);

        if ($filters['search'] !== '') {
            $search = trim($filters['search']);
            $like = '%' . $this->escapeLike($search) . '%';

            $query->where(function ($q) use ($like) {
                $q->where('pt.kode_bayar', 'like', $like)
                    ->orWhere('pt.booking_id', 'like', $like)
                    ->orWhere('pt.id', 'like', $like)
                    ->orWhere('pt.referensi_gateway', 'like', $like)
                    ->orWhere('u.no_hp_email', 'like', $like);
            });
        }

        if ($filters['status'] !== '') {
            $query->where('pt.status_pembayaran', $filters['status']);
        }

        if ($filters['method'] !== '') {
            $query->where('pt.metode_pembayaran', $filters['method']);
        }

        $payments = $query
            ->orderByDesc('pt.created_at')
            ->orderByDesc('pt.id')
            ->paginate(15)
            ->withQueryString();

        $genericIds = $payments->getCollection()
            ->filter(fn ($item) => PaymentMethodFormatter::isGeneric($item->metode_pembayaran ?? null))
            ->pluck('id')
            ->filter()
            ->values()
            ->all();

        $callbackMethods = $this->resolveCallbackMethods($genericIds);

        $payments->getCollection()->transform(function ($payment) use ($callbackMethods) {
            $payment->visitor_masked = $this->maskContact($payment->visitor_contact ?? null);
            unset($payment->visitor_contact);

            $effectiveMethod = $payment->metode_pembayaran ?? null;
            if (PaymentMethodFormatter::isGeneric($effectiveMethod) && isset($callbackMethods[$payment->id])) {
                $effectiveMethod = $callbackMethods[$payment->id];
            }

            $payment->method_label = PaymentMethodFormatter::label(
                $effectiveMethod,
                $payment->status_pembayaran ?? null
            );
            $payment->method_icon = PaymentMethodFormatter::icon($effectiveMethod);
            $payment->booking_short = $this->shortUuid($payment->booking_id ?? null);
            $payment->created_at_wib = $this->toWib($payment->created_at ?? null);
            $payment->expired_at_wib = $this->toWib($payment->expired_at ?? null);

            return $payment;
        });

        // Statistik menggunakan nilai status asli dari database (normalisasi huruf besar).
        $statusCounts = DB::table('payment_transactions')
            ->selectRaw('UPPER(status_pembayaran) as status_pembayaran, COUNT(*) as total')
            ->groupByRaw('UPPER(status_pembayaran)')
            ->pluck('total', 'status_pembayaran');

        $statistics = [
            'total' => DB::table('payment_transactions')->count(),
            'by_status' => $statusCounts,
        ];

        $statuses = DB::table('payment_transactions')
            ->whereNotNull('status_pembayaran')
            ->distinct()
            ->orderBy('status_pembayaran')
            ->pluck('status_pembayaran');

        $methods = DB::table('payment_transactions')
            ->whereNotNull('metode_pembayaran')
            ->distinct()
            ->orderBy('metode_pembayaran')
            ->pluck('metode_pembayaran');

        $methodLabels = $methods
            ->mapWithKeys(fn ($method) => [$method => PaymentMethodFormatter::label($method)])
            ->all();

        return view('admin.payment.pembayaran', [
            'payments' => $payments,
            'statistics' => $statistics,
            'statuses' => $statuses,
            'methods' => $methods,
            'methodLabels' => $methodLabels,
            'filters' => $filters,
        ]);
    }

    public function show(string $payment)
    {
        // Hanya mengambil kolom aman — tidak pernah memuat snap_token atau data rahasia gateway.
        $record = DB::table('payment_transactions')
            ->where('id', $payment)
            ->select([
                'id',
                'booking_id',
                'kode_bayar',
                'metode_pembayaran',
                'nominal',
                'status_pembayaran',
                'jumlah_retry',
                'referensi_gateway',
                'expired_at',
                'created_at',
            ])
            ->first();

        abort_if(!$record, 404);

        $booking = DB::table('bookings as b')
            ->leftJoin('users as u', 'u.id', '=', 'b.user_id')
            ->leftJoin('identities as i', 'i.id', '=', 'b.identity_id')
            ->leftJoin('event_schedules as es', 'es.id', '=', 'b.event_schedule_id')
            ->leftJoin('events as e', 'e.id', '=', 'es.event_id')
            ->where('b.id', $record->booking_id)
            ->select([
                'b.id',
                'b.jenis_booking',
                'b.status_booking',
                'u.no_hp_email as visitor_contact',
                'i.status_warga_kota',
                'e.nama_event',
            ])
            ->first();

        $visitorMasked = null;
        if ($booking) {
            $visitorMasked = $this->maskContact($booking->visitor_contact ?? null);
            unset($booking->visitor_contact);
        }

        $effectiveMethod = $record->metode_pembayaran ?? null;
        if (PaymentMethodFormatter::isGeneric($effectiveMethod)) {
            $fallback = $this->resolveCallbackMethods([$record->id]);
            if (isset($fallback[$record->id])) {
                $effectiveMethod = $fallback[$record->id];
            }
        }

        return view('admin.payment.show', [
            'payment' => $record,
            'booking' => $booking,
            'visitorMasked' => $visitorMasked,
            'methodLabel' => PaymentMethodFormatter::label(
                $effectiveMethod,
                $record->status_pembayaran ?? null
            ),
            'createdAtWib' => $this->toWib($record->created_at ?? null),
            'expiredAtWib' => $this->toWib($record->expired_at ?? null),
            'bookingShort' => $this->shortUuid($booking->id ?? $record->booking_id ?? null),
        ]);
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

    /**
     * Fallback aman untuk transaksi lama yang masih menyimpan 'MIDTRANS'
     * tetapi sudah memiliki callback valid di payment_gateway_callbacks.
     *
     * @param  array<int, string>  $transactionIds
     * @return array<string, string>
     */
    private function resolveCallbackMethods(array $transactionIds): array
    {
        if ($transactionIds === []) {
            return [];
        }

        $callbacks = DB::table('payment_gateway_callbacks')
            ->whereIn('transaction_id', $transactionIds)
            ->where('signature_valid', true)
            ->orderByDesc('received_at')
            ->select(['transaction_id', 'raw_payload'])
            ->get();

        $resolved = [];
        foreach ($callbacks as $cb) {
            if (isset($resolved[$cb->transaction_id])) {
                continue;
            }

            $payload = is_string($cb->raw_payload)
                ? json_decode($cb->raw_payload, true)
                : $cb->raw_payload;

            $method = PaymentMethodFormatter::extractFromGateway($payload);
            if ($method !== null) {
                $resolved[$cb->transaction_id] = $method;
            }
        }

        return $resolved;
    }
}
