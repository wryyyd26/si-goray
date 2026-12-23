<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminGlobalSearchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $raw = trim((string) $request->query('q', ''));
        $query = mb_substr($raw, 0, 100);

        if (mb_strlen($query) < 2) {
            return response()->json([
                'query' => $query,
                'total' => 0,
                'groups' => [],
            ]);
        }

        $like = '%' . $this->escapeLike($query) . '%';
        $lowerQuery = mb_strtolower($query);
        $groups = [];

        // 1. Navigasi cepat halaman admin
        $quickPages = $this->searchQuickPages($lowerQuery);
        if ($quickPages !== []) {
            $groups[] = [
                'key' => 'menu',
                'label' => 'Menu Admin',
                'items' => $quickPages,
            ];
        }

        // 2. Tiket Event
        $events = DB::table('events')
            ->select(['id', 'nama_event', 'category', 'status'])
            ->where(function ($q) use ($like) {
                $q->where('nama_event', 'like', $like)
                    ->orWhere('category', 'like', $like)
                    ->orWhere('deskripsi', 'like', $like);
            })
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(function ($event) {
                $isActive = strtolower((string) ($event->status ?? '')) === 'active';

                return [
                    'title' => (string) ($event->nama_event ?: 'Event'),
                    'subtitle' => 'Kategori: ' . ucfirst((string) ($event->category ?: 'Event')),
                    'badge' => $isActive ? 'Aktif' : ucfirst((string) ($event->status ?: 'Nonaktif')),
                    'badge_tone' => $isActive ? 'success' : 'neutral',
                    'icon' => 'storefront',
                    'url' => route('admin.events.edit', $event->id),
                ];
            })
            ->all();

        if ($events !== []) {
            $groups[] = [
                'key' => 'events',
                'label' => 'Tiket Event',
                'items' => $events,
            ];
        }

        // 3. Pembayaran
        $payments = DB::table('payment_transactions as p')
            ->leftJoin('bookings as b', 'b.id', '=', 'p.booking_id')
            ->leftJoin('users as u', 'u.id', '=', 'b.user_id')
            ->select([
                'p.id',
                'p.kode_bayar',
                'p.nominal',
                'p.status_pembayaran',
                'p.metode_pembayaran',
                'u.no_hp_email',
            ])
            ->where(function ($q) use ($like) {
                $q->where('p.kode_bayar', 'like', $like)
                    ->orWhere('p.referensi_gateway', 'like', $like)
                    ->orWhere('p.metode_pembayaran', 'like', $like)
                    ->orWhere('p.status_pembayaran', 'like', $like)
                    ->orWhere('u.no_hp_email', 'like', $like);
            })
            ->orderByDesc('p.created_at')
            ->limit(5)
            ->get()
            ->map(function ($tx) {
                $status = strtoupper((string) $tx->status_pembayaran);
                [$label, $tone] = match ($status) {
                    'SUCCESS' => ['Selesai', 'success'],
                    'PENDING' => ['Menunggu', 'warning'],
                    default => ['Gagal / Batal', 'danger'],
                };

                $nominal = 'Rp ' . number_format((float) $tx->nominal, 0, ',', '.');
                $contact = $tx->no_hp_email ? $this->maskContact((string) $tx->no_hp_email) : 'Pengunjung';

                return [
                    'title' => (string) $tx->kode_bayar,
                    'subtitle' => $contact . ' · ' . $nominal,
                    'badge' => $label,
                    'badge_tone' => $tone,
                    'icon' => 'credit_card',
                    'url' => route('admin.payment.show', $tx->id),
                ];
            })
            ->all();

        if ($payments !== []) {
            $groups[] = [
                'key' => 'payments',
                'label' => 'Pembayaran',
                'items' => $payments,
            ];
        }

        // 4. Pemesanan (Booking)
        $bookings = DB::table('bookings as b')
            ->leftJoin('users as u', 'u.id', '=', 'b.user_id')
            ->select([
                'b.id',
                'b.jenis_booking',
                'b.status_booking',
                'b.created_at',
                'u.no_hp_email',
            ])
            ->where(function ($q) use ($like) {
                $q->where('b.id', 'like', $like)
                    ->orWhere('b.jenis_booking', 'like', $like)
                    ->orWhere('b.status_booking', 'like', $like)
                    ->orWhere('u.no_hp_email', 'like', $like);
            })
            ->orderByDesc('b.created_at')
            ->limit(5)
            ->get()
            ->map(function ($booking) {
                $jenis = strtoupper((string) $booking->jenis_booking) === 'EVENT' ? 'Event' : 'Reguler';
                $status = strtoupper((string) ($booking->status_booking ?? ''));
                $tone = match ($status) {
                    'CONFIRMED', 'PAID', 'ACTIVE', 'USED', 'SELESAI' => 'success',
                    'PENDING', 'MENUNGGU', 'WAITING_PAYMENT' => 'warning',
                    'CANCELLED', 'CANCELED', 'EXPIRED', 'FAILED' => 'danger',
                    default => 'neutral',
                };
                $contact = $booking->no_hp_email ? $this->maskContact((string) $booking->no_hp_email) : 'Pengunjung';
                $shortId = strtoupper(substr((string) $booking->id, 0, 8));

                return [
                    'title' => "Pemesanan {$jenis} #{$shortId}",
                    'subtitle' => $contact . ' · ' . ($booking->created_at ? Carbon::parse($booking->created_at)->format('d M Y, H:i') : '-'),
                    'badge' => $status !== '' ? $status : $jenis,
                    'badge_tone' => $tone,
                    'icon' => 'receipt_long',
                    'url' => route('admin.booking.show', $booking->id),
                ];
            })
            ->all();

        if ($bookings !== []) {
            $groups[] = [
                'key' => 'bookings',
                'label' => 'Pemesanan',
                'items' => $bookings,
            ];
        }

        // 5. Slot Tiket Reguler (berdasarkan tanggal YYYY-MM-DD atau kata kunci reguler/slot)
        $slotQuery = DB::table('regular_slots')
            ->selectRaw('tanggal, COUNT(*) as total_sesi, COALESCE(SUM(kapasitas), 0) as total_kapasitas, COALESCE(SUM(kuota_terpakai), 0) as total_terpakai')
            ->groupBy('tanggal')
            ->orderByDesc('tanggal')
            ->limit(5);

        if (str_contains($lowerQuery, 'reguler') || str_contains($lowerQuery, 'slot') || str_contains($lowerQuery, 'jadwal')) {
            $regularSlots = $slotQuery->get();
        } else {
            $regularSlots = $slotQuery->where('tanggal', 'like', $like)->get();
        }

        $regularItems = $regularSlots->map(function ($slot) {
            $date = Carbon::parse($slot->tanggal);
            $dateKey = $date->toDateString();

            return [
                'title' => 'Slot Reguler · ' . $date->locale('id')->translatedFormat('d F Y'),
                'subtitle' => "{$slot->total_sesi} sesi · Terpakai {$slot->total_terpakai} / {$slot->total_kapasitas}",
                'badge' => $dateKey,
                'badge_tone' => 'neutral',
                'icon' => 'confirmation_number',
                'url' => route('admin.reguler.edit', ['date' => $dateKey]),
            ];
        })->all();

        if ($regularItems !== []) {
            $groups[] = [
                'key' => 'regular_slots',
                'label' => 'Tiket Reguler',
                'items' => $regularItems,
            ];
        }

        // 6. Pengguna
        $users = DB::table('users')
            ->select(['id', 'no_hp_email', 'status_otp', 'created_at'])
            ->where(function ($q) use ($like) {
                $q->where('no_hp_email', 'like', $like)
                    ->orWhere('id', 'like', $like);
            })
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(function ($user) {
                $verified = (bool) $user->status_otp;

                return [
                    'title' => (string) ($user->no_hp_email ?: $user->id),
                    'subtitle' => 'Terdaftar ' . ($user->created_at ? Carbon::parse($user->created_at)->format('d M Y') : '-'),
                    'badge' => $verified ? 'Terverifikasi' : 'Belum OTP',
                    'badge_tone' => $verified ? 'success' : 'warning',
                    'icon' => 'account_circle',
                    'url' => route('admin.user.detail', $user->id),
                ];
            })
            ->all();

        if ($users !== []) {
            $groups[] = [
                'key' => 'users',
                'label' => 'Pengguna',
                'items' => $users,
            ];
        }

        // 7. Petugas Gerbang
        $officers = DB::table('petugas_gerbang as pg')
            ->leftJoin('users as u', 'u.id', '=', 'pg.user_id')
            ->select(['pg.id', 'pg.nama', 'pg.username', 'pg.no_hp', 'pg.aktif', 'u.no_hp_email'])
            ->where(function ($q) use ($like) {
                $q->where('pg.nama', 'like', $like)
                    ->orWhere('pg.username', 'like', $like)
                    ->orWhere('pg.no_hp', 'like', $like)
                    ->orWhere('u.no_hp_email', 'like', $like);
            })
            ->orderBy('pg.nama')
            ->limit(5)
            ->get()
            ->map(function ($officer) {
                $active = (bool) $officer->aktif;

                return [
                    'title' => (string) $officer->nama,
                    'subtitle' => '@' . $officer->username . ($officer->no_hp ? ' · ' . $officer->no_hp : ''),
                    'badge' => $active ? 'Aktif' : 'Nonaktif',
                    'badge_tone' => $active ? 'success' : 'danger',
                    'icon' => 'badge',
                    'url' => route('admin.petugas-gerbang.show', $officer->id),
                ];
            })
            ->all();

        if ($officers !== []) {
            $groups[] = [
                'key' => 'officers',
                'label' => 'Petugas Gerbang',
                'items' => $officers,
            ];
        }

        // 8. Saran & Masukan
        $feedbacks = DB::table('saran_masukan')
            ->select(['id', 'name', 'email', 'category', 'subject', 'status'])
            ->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('subject', 'like', $like)
                    ->orWhere('category', 'like', $like);
            })
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                $status = strtolower((string) ($item->status ?? 'baru'));
                $tone = match ($status) {
                    'selesai' => 'success',
                    'diproses' => 'warning',
                    default => 'danger',
                };

                return [
                    'title' => (string) ($item->subject ?: 'Pesan Masuk'),
                    'subtitle' => "{$item->name} ({$item->email})",
                    'badge' => ucfirst($status),
                    'badge_tone' => $tone,
                    'icon' => 'mail',
                    'url' => route('admin.saran-masukan.detail', $item->id),
                ];
            })
            ->all();

        if ($feedbacks !== []) {
            $groups[] = [
                'key' => 'feedback',
                'label' => 'Saran & Masukan',
                'items' => $feedbacks,
            ];
        }

        $total = array_sum(array_map(fn (array $group) => count($group['items']), $groups));

        return response()->json([
            'query' => $query,
            'total' => $total,
            'groups' => $groups,
        ]);
    }

    private function searchQuickPages(string $lowerQuery): array
    {
        $pages = [
            [
                'title' => 'Dashboard',
                'subtitle' => 'Ringkasan statistik, grafik pemesanan & transaksi terbaru',
                'keywords' => 'dashboard beranda ringkasan statistik grafik',
                'icon' => 'dashboard',
                'url' => route('admin.dashboard'),
            ],
            [
                'title' => 'Tiket Reguler',
                'subtitle' => 'Kalender slot harian, kuota, dan tarif tiket reguler',
                'keywords' => 'tiket reguler slot kuota jadwal tarif kalender',
                'icon' => 'confirmation_number',
                'url' => route('admin.reguler.index'),
            ],
            [
                'title' => 'Tiket Event',
                'subtitle' => 'Kelola daftar event, jadwal, dan harga tiket event',
                'keywords' => 'tiket event acara konser olahraga futsal tambah event',
                'icon' => 'storefront',
                'url' => route('admin.events.index'),
            ],
            [
                'title' => 'Kelola Pemesanan',
                'subtitle' => 'Daftar seluruh pemesanan tiket pengunjung',
                'keywords' => 'kelola pemesanan booking pesanan order',
                'icon' => 'receipt_long',
                'url' => route('admin.booking.pemesanan'),
            ],
            [
                'title' => 'Kelola Pembayaran',
                'subtitle' => 'Pantau status transaksi pembayaran dan gateway',
                'keywords' => 'kelola pembayaran payment transaksi midtrans invoice',
                'icon' => 'credit_card',
                'url' => route('admin.payment.pembayaran'),
            ],
            [
                'title' => 'Kelola User',
                'subtitle' => 'Daftar akun pengguna terdaftar di MAJA-TIX',
                'keywords' => 'kelola user pengguna pengunjung akun',
                'icon' => 'account_circle',
                'url' => route('admin.user.index'),
            ],
            [
                'title' => 'Kelola Petugas Gerbang',
                'subtitle' => 'Akun dan status aktif petugas pemindai gerbang',
                'keywords' => 'kelola petugas gerbang officer gate scanner',
                'icon' => 'badge',
                'url' => route('admin.petugas-gerbang.index'),
            ],
            [
                'title' => 'Saran & Masukan',
                'subtitle' => 'Pesan feedback dan pertanyaan reservasi pengguna',
                'keywords' => 'saran masukan feedback pesan kontak inbox',
                'icon' => 'mail',
                'url' => route('admin.saran-masukan.index'),
            ],
            [
                'title' => 'Laporan',
                'subtitle' => 'Rekap operasional dan ekspor Excel / PDF',
                'keywords' => 'laporan report rekap ekspor export excel pdf',
                'icon' => 'bar_chart',
                'url' => route('admin.report.index'),
            ],
            [
                'title' => 'Notifikasi Admin',
                'subtitle' => 'Seluruh riwayat notifikasi sistem admin',
                'keywords' => 'notifikasi pemberitahuan alerts bell',
                'icon' => 'notifications',
                'url' => route('admin.notifications.index'),
            ],
        ];

        $matched = [];
        foreach ($pages as $page) {
            if (
                str_contains(mb_strtolower($page['title']), $lowerQuery)
                || str_contains(mb_strtolower($page['keywords']), $lowerQuery)
            ) {
                $matched[] = [
                    'title' => $page['title'],
                    'subtitle' => $page['subtitle'],
                    'badge' => 'Halaman',
                    'badge_tone' => 'neutral',
                    'icon' => $page['icon'],
                    'url' => $page['url'],
                ];
            }
            if (count($matched) >= 4) {
                break;
            }
        }

        return $matched;
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    private function maskContact(string $contact): string
    {
        if (str_contains($contact, '@')) {
            [$name, $domain] = explode('@', $contact, 2);

            return mb_substr($name, 0, 2) . '***@' . $domain;
        }

        return mb_strlen($contact) > 4
            ? '***' . mb_substr($contact, -4)
            : $contact;
    }
}
