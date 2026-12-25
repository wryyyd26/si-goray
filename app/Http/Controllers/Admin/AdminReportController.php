<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PaymentMethodFormatter;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Facades\Excel;

class AdminReportController extends Controller
{
    private const HEADINGS = [
        'No.',
        'Tanggal (WIB)',
        'Kode',
        'Jenis Laporan',
        'Domisili Warga',
        'Kategori Tiket',
        'Metode Pembayaran',
        'Nominal (Rp)',
        'Status',
    ];

    public function index(Request $request)
    {
        [$tanggalMulai, $tanggalAkhir, $jenis, $domisili] = $this->filters($request);

        $mulaiWib = Carbon::createFromFormat('Y-m-d', $tanggalMulai, 'Asia/Jakarta')->startOfDay();
        $akhirWib = Carbon::createFromFormat('Y-m-d', $tanggalAkhir, 'Asia/Jakarta')->endOfDay();

        if ($akhirWib->lt($mulaiWib)) {
            return back()->withErrors([
                'tanggal_akhir' => 'Tanggal akhir harus sama atau setelah tanggal mulai.',
            ])->withInput();
        }

        $appTz = config('app.timezone', 'UTC');
        [$laporanAll, $ringkasan] = $this->buildReport(
            $mulaiWib->copy()->timezone($appTz),
            $akhirWib->copy()->timezone($appTz),
            $jenis,
            $domisili
        );

        // Pagination khusus tampilan web (15 baris per halaman);
        // Ekspor Excel & PDF tetap memuat seluruh data sesuai filter.
        $perPage = 15;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $laporan = new LengthAwarePaginator(
            $laporanAll->forPage($currentPage, $perPage)->values(),
            $laporanAll->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('admin.report.index', compact(
            'tanggalMulai',
            'tanggalAkhir',
            'jenis',
            'domisili',
            'ringkasan',
            'laporan'
        ));
    }

    /** Dipanggil tombol Ekspor Excel / Ekspor PDF di halaman laporan. */
    public function export(Request $request, string $format)
    {
        [$tanggalMulai, $tanggalAkhir, $jenis, $domisili] = $this->filters($request);

        $appTz = config('app.timezone', 'UTC');
        $mulai = Carbon::createFromFormat('Y-m-d', $tanggalMulai, 'Asia/Jakarta')->startOfDay()->timezone($appTz);
        $akhir = Carbon::createFromFormat('Y-m-d', $tanggalAkhir, 'Asia/Jakarta')->endOfDay()->timezone($appTz);

        [$laporan, $ringkasan] = $this->buildReport($mulai, $akhir, $jenis, $domisili);

        if ($laporan->isEmpty()) {
            $message = 'Tidak ada data untuk diekspor pada filter ini.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->with('error', $message);
        }

        $rows = $laporan->values()->map(fn(array $r, int $index) => [
            $index + 1,
            $r['tanggal_export'],
            $r['kode'],
            $this->formatJenisLabel($r['jenis']),
            $r['domisili_label'],
            $r['kategori_tiket'],
            $r['metode_pembayaran'],
            $r['nominal'] !== null
                ? 'Rp ' . number_format((float) $r['nominal'], 0, ',', '.')
                : '-',
            $r['status_label'],
        ]);

        $periodeLabel = Carbon::createFromFormat('Y-m-d', $tanggalMulai, 'Asia/Jakarta')->locale('id')->translatedFormat('d F Y')
            . ' s.d. '
            . Carbon::createFromFormat('Y-m-d', $tanggalAkhir, 'Asia/Jakarta')->locale('id')->translatedFormat('d F Y');

        $generatedAtWib = now('Asia/Jakarta')->locale('id');
        $filename = "laporan-majatix-{$tanggalMulai}-sd-{$tanggalAkhir}-{$jenis}-{$domisili}";

        if ($format === 'excel') {
            $sheetRows = [
                ['LAPORAN OPERASIONAL & KUNJUNGAN GOR SENI MAJAPAHIT (MAJA-TIX)'],
                ['Periode', $periodeLabel],
                ['Jenis Laporan', $this->formatJenisLabel($jenis)],
                ['Filter Domisili', $this->formatDomisiliFilterLabel($domisili)],
                ['Waktu Ekspor', $generatedAtWib->translatedFormat('d F Y, H:i') . ' WIB'],
                [],
                ['RINGKASAN REKAPITULASI'],
                [
                    'Warga Kota Mojokerto Datang ke GOR (Scan Berhasil)',
                    $ringkasan['kunjungan_warga_kota'] . ' kunjungan dari '
                        . $ringkasan['pengunjung_warga_kota'] . ' pengunjung berbeda ('
                        . $ringkasan['persen_warga_kota'] . '%)',
                ],
                [
                    'Non-Warga Kota Mojokerto Datang ke GOR (Scan Berhasil)',
                    $ringkasan['kunjungan_non_warga'] . ' kunjungan dari '
                        . $ringkasan['pengunjung_non_warga'] . ' pengunjung berbeda ('
                        . $ringkasan['persen_non_warga'] . '%)',
                ],
                ['Total Tiket Digunakan di Gerbang', $ringkasan['tiket_digunakan'] . ' kunjungan'],
                ['Total Registrasi Akun', $ringkasan['registrasi'] . ' akun'],
                ['Pembayaran Retribusi Berhasil', $ringkasan['pembayaran'] . ' transaksi'],
                ['Total Pendapatan Retribusi', 'Rp ' . number_format((float) $ringkasan['total_pendapatan'], 0, ',', '.')],
                [],
                self::HEADINGS,
                ...$rows->all(),
            ];

            return Excel::download(
                new class($sheetRows) implements FromArray, ShouldAutoSize, WithTitle {
                    public function __construct(private array $sheetRows) {}

                    public function array(): array
                    {
                        return $this->sheetRows;
                    }

                    public function title(): string
                    {
                        return 'Laporan MAJA-TIX';
                    }
                },
                $filename . '.xlsx'
            );
        }

        return Pdf::loadView('admin.report.pdf', [
            'rows' => $rows,
            'headings' => self::HEADINGS,
            'ringkasan' => $ringkasan,
            'tanggalMulai' => $tanggalMulai,
            'tanggalAkhir' => $tanggalAkhir,
            'periodeLabel' => $periodeLabel,
            'jenis' => $jenis,
            'jenisLabel' => $this->formatJenisLabel($jenis),
            'domisili' => $domisili,
            'domisiliLabel' => $this->formatDomisiliFilterLabel($domisili),
            'generatedAt' => $generatedAtWib,
        ])->setPaper('a4', 'landscape')->download($filename . '.pdf');
    }

    /** Validasi filter, dipakai bersama oleh index() dan export(). */
    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_akhir' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'jenis' => ['nullable', 'in:semua,registrasi,tiket,pembayaran'],
            'domisili' => ['nullable', 'in:semua,warga_kota,non_warga'],
        ]);

        return [
            $validated['tanggal_mulai'] ?? now('Asia/Jakarta')->startOfMonth()->toDateString(),
            $validated['tanggal_akhir'] ?? now('Asia/Jakarta')->toDateString(),
            $validated['jenis'] ?? 'semua',
            $validated['domisili'] ?? 'semua',
        ];
    }

    /**
     * Membangun data tabel dan ringkasan rekapitulasi secara terpadu
     * agar tampilan layar, Excel, dan PDF selalu konsisten.
     */
    private function buildReport(Carbon $mulai, Carbon $akhir, string $jenis, string $domisili): array
    {
        $laporan = collect();

        $ringkasan = [
            'registrasi' => 0,
            'tiket_digunakan' => 0,
            'kunjungan_warga_kota' => 0,
            'kunjungan_non_warga' => 0,
            'kunjungan_belum_verifikasi' => 0,
            'pengunjung_warga_kota' => 0,
            'pengunjung_non_warga' => 0,
            'persen_warga_kota' => 0.0,
            'persen_non_warga' => 0.0,
            'pembayaran' => 0,
            'total_pendapatan' => 0.0,
        ];

        // 1. Registrasi akun: berdasarkan waktu akun dibuat.
        if (in_array($jenis, ['semua', 'registrasi'], true)) {
            $users = DB::table('users')
                ->whereBetween('created_at', [$mulai, $akhir])
                ->get(['id', 'created_at']);

            // Ambil status domisili terbaru per user tanpa menyentuh NIK/data terenkripsi.
            $userIds = $users->pluck('id')->all();
            $identitiesByUser = $userIds === []
                ? collect()
                : DB::table('identities')
                ->whereIn('user_id', $userIds)
                ->orderByDesc('created_at')
                ->get(['user_id', 'status_warga_kota'])
                ->unique('user_id')
                ->keyBy('user_id');

            foreach ($users as $user) {
                $identity = $identitiesByUser->get($user->id);
                $dom = $this->resolveDomisili($identity?->status_warga_kota);

                if (!$this->matchesDomisili($dom['key'], $domisili)) {
                    continue;
                }

                $ringkasan['registrasi']++;
                $waktu = $this->formatDateTimeWib($user->created_at);

                $laporan->push([
                    'tanggal' => $user->created_at,
                    'tanggal_date' => $waktu['date'],
                    'tanggal_time' => $waktu['time'],
                    'tanggal_export' => $waktu['export'],
                    'kode' => $user->id,
                    'kode_short' => $this->shortUuid($user->id),
                    'jenis' => 'registrasi',
                    'domisili_key' => $dom['key'],
                    'domisili_label' => $dom['label'],
                    'kategori_tiket' => '-',
                    'kategori_tiket_type' => null,
                    'metode_pembayaran' => '-',
                    'nominal' => null,
                    'status_label' => 'Akun Terdaftar',
                    'status_tone' => 'info',
                ]);
            }
        }

        // 2. Tiket digunakan: hanya scan gerbang yang berhasil (pengunjung hadir fisik ke GOR).
        if (in_array($jenis, ['semua', 'tiket'], true)) {
            $scans = DB::table('access_logs as al')
                ->join('qr_tickets as qt', 'qt.id', '=', 'al.qr_ticket_id')
                ->leftJoin('bookings as b', 'b.id', '=', 'qt.booking_id')
                ->leftJoin('identities as i', 'i.id', '=', 'b.identity_id')
                ->leftJoin('event_schedules as es', 'es.id', '=', 'b.event_schedule_id')
                ->leftJoin('events as e', 'e.id', '=', 'es.event_id')
                ->where('al.hasil_validasi', 'BERHASIL')
                ->whereBetween('al.waktu_scan', [$mulai, $akhir])
                ->get([
                    'al.id',
                    'al.waktu_scan',
                    'qt.booking_id',
                    'b.user_id',
                    'b.identity_id',
                    'b.jenis_booking',
                    'i.status_warga_kota',
                    'e.nama_event',
                ]);

            $pengunjungWargaIds = [];
            $pengunjungNonWargaIds = [];

            foreach ($scans as $scan) {
                $dom = $this->resolveDomisili($scan->status_warga_kota);

                if (!$this->matchesDomisili($dom['key'], $domisili)) {
                    continue;
                }

                $ringkasan['tiket_digunakan']++;
                $personKey = (string) ($scan->identity_id ?: ($scan->user_id ?: $scan->booking_id));

                if ($dom['key'] === 'warga_kota') {
                    $ringkasan['kunjungan_warga_kota']++;
                    $pengunjungWargaIds[$personKey] = true;
                } elseif ($dom['key'] === 'non_warga') {
                    $ringkasan['kunjungan_non_warga']++;
                    $pengunjungNonWargaIds[$personKey] = true;
                } else {
                    $ringkasan['kunjungan_belum_verifikasi']++;
                }

                $waktu = $this->formatDateTimeWib($scan->waktu_scan);
                $ticketInfo = $this->formatTicketCategory($scan->jenis_booking ?? null, $scan->nama_event ?? null);

                $laporan->push([
                    'tanggal' => $scan->waktu_scan,
                    'tanggal_date' => $waktu['date'],
                    'tanggal_time' => $waktu['time'],
                    'tanggal_export' => $waktu['export'],
                    'kode' => $scan->booking_id,
                    'kode_short' => $this->shortUuid($scan->booking_id),
                    'jenis' => 'tiket',
                    'domisili_key' => $dom['key'],
                    'domisili_label' => $dom['label'],
                    'kategori_tiket' => $ticketInfo['label'],
                    'kategori_tiket_type' => $ticketInfo['type'],
                    'metode_pembayaran' => '-',
                    'nominal' => null,
                    'status_label' => 'Hadir (Tiket Digunakan)',
                    'status_tone' => 'success',
                ]);
            }

            $ringkasan['pengunjung_warga_kota'] = count($pengunjungWargaIds);
            $ringkasan['pengunjung_non_warga'] = count($pengunjungNonWargaIds);

            if ($ringkasan['tiket_digunakan'] > 0) {
                $ringkasan['persen_warga_kota'] = round(
                    ($ringkasan['kunjungan_warga_kota'] / $ringkasan['tiket_digunakan']) * 100,
                    1
                );
                $ringkasan['persen_non_warga'] = round(
                    ($ringkasan['kunjungan_non_warga'] / $ringkasan['tiket_digunakan']) * 100,
                    1
                );
            }
        }

        // 3. Pembayaran: periode berdasarkan created_at transaksi.
        if (in_array($jenis, ['semua', 'pembayaran'], true)) {
            $payments = DB::table('payment_transactions as pt')
                ->leftJoin('bookings as b', 'b.id', '=', 'pt.booking_id')
                ->leftJoin('identities as i', 'i.id', '=', 'b.identity_id')
                ->leftJoin('event_schedules as es', 'es.id', '=', 'b.event_schedule_id')
                ->leftJoin('events as e', 'e.id', '=', 'es.event_id')
                ->whereBetween('pt.created_at', [$mulai, $akhir])
                ->get([
                    'pt.id',
                    'pt.booking_id',
                    'pt.metode_pembayaran',
                    'pt.nominal',
                    'pt.status_pembayaran',
                    'pt.created_at',
                    'b.jenis_booking',
                    'i.status_warga_kota',
                    'e.nama_event',
                ]);

            $genericIds = $payments
                ->filter(fn($p) => PaymentMethodFormatter::isGeneric($p->metode_pembayaran ?? null))
                ->pluck('id')
                ->filter()
                ->values()
                ->all();

            $callbackMethods = $this->resolveCallbackMethods($genericIds);

            foreach ($payments as $payment) {
                $dom = $this->resolveDomisili($payment->status_warga_kota);

                if (!$this->matchesDomisili($dom['key'], $domisili)) {
                    continue;
                }

                $statusUpper = strtoupper((string) $payment->status_pembayaran);
                if ($statusUpper === 'SUCCESS') {
                    $ringkasan['pembayaran']++;
                    $ringkasan['total_pendapatan'] += (float) ($payment->nominal ?? 0);
                }

                [$statusLabel, $statusTone] = match ($statusUpper) {
                    'SUCCESS' => ['Pembayaran Berhasil', 'success'],
                    'PENDING' => ['Menunggu Pembayaran', 'pending'],
                    'FAILED' => ['Pembayaran Gagal', 'danger'],
                    'CANCELLED', 'CANCELED' => ['Dibatalkan', 'danger'],
                    'EXPIRED' => ['Kedaluwarsa', 'neutral'],
                    default => ['Status Lainnya', 'neutral'],
                };

                $effectiveMethod = $payment->metode_pembayaran ?? null;
                if (PaymentMethodFormatter::isGeneric($effectiveMethod) && isset($callbackMethods[$payment->id])) {
                    $effectiveMethod = $callbackMethods[$payment->id];
                }

                $waktu = $this->formatDateTimeWib($payment->created_at);
                $ticketInfo = $this->formatTicketCategory($payment->jenis_booking ?? null, $payment->nama_event ?? null);

                $laporan->push([
                    'tanggal' => $payment->created_at,
                    'tanggal_date' => $waktu['date'],
                    'tanggal_time' => $waktu['time'],
                    'tanggal_export' => $waktu['export'],
                    'kode' => $payment->booking_id,
                    'kode_short' => $this->shortUuid($payment->booking_id),
                    'jenis' => 'pembayaran',
                    'domisili_key' => $dom['key'],
                    'domisili_label' => $dom['label'],
                    'kategori_tiket' => $ticketInfo['label'],
                    'kategori_tiket_type' => $ticketInfo['type'],
                    'metode_pembayaran' => PaymentMethodFormatter::label(
                        $effectiveMethod,
                        $payment->status_pembayaran
                    ),
                    'nominal' => (float) ($payment->nominal ?? 0),
                    'status_label' => $statusLabel,
                    'status_tone' => $statusTone,
                ]);
            }
        }

        return [$laporan->sortByDesc('tanggal')->values(), $ringkasan];
    }

    private function resolveDomisili(mixed $statusWargaKota): array
    {
        if ($statusWargaKota === null) {
            return [
                'key' => 'belum_terverifikasi',
                'label' => 'Belum Terverifikasi',
            ];
        }

        if ((bool) $statusWargaKota) {
            return [
                'key' => 'warga_kota',
                'label' => 'Warga Kota Mojokerto',
            ];
        }

        return [
            'key' => 'non_warga',
            'label' => 'Non-Warga Kota Mojokerto',
        ];
    }

    private function matchesDomisili(string $itemKey, string $filterDomisili): bool
    {
        if ($filterDomisili === 'semua') {
            return true;
        }

        return $itemKey === $filterDomisili;
    }

    private function formatTicketCategory(?string $jenisBooking, ?string $namaEvent): array
    {
        $type = strtoupper(trim((string) $jenisBooking));

        if ($type === 'REGULER') {
            return [
                'type' => 'regular',
                'label' => 'Tiket Reguler',
            ];
        }

        if ($type === 'EVENT') {
            $eventName = trim((string) $namaEvent);

            return [
                'type' => 'event',
                'label' => $eventName !== '' ? 'Event: ' . $eventName : 'Tiket Event',
            ];
        }

        return [
            'type' => null,
            'label' => '-',
        ];
    }

    private function formatDateTimeWib(mixed $timestamp): array
    {
        if (!$timestamp) {
            return [
                'date' => '-',
                'time' => '',
                'export' => '-',
            ];
        }

        $wib = Carbon::parse($timestamp)->timezone('Asia/Jakarta')->locale('id');

        return [
            'date' => $wib->translatedFormat('d M Y'),
            'time' => $wib->format('H:i') . ' WIB',
            'export' => $wib->format('d/m/Y H:i') . ' WIB',
        ];
    }

    private function shortUuid(?string $uuid): string
    {
        if (!$uuid) {
            return '-';
        }

        return '#' . strtoupper(substr($uuid, 0, 8));
    }

    private function formatJenisLabel(string $jenis): string
    {
        return match ($jenis) {
            'registrasi' => 'Registrasi',
            'tiket' => 'Penggunaan Tiket',
            'pembayaran' => 'Pembayaran',
            default => 'Semua Laporan',
        };
    }

    private function formatDomisiliFilterLabel(string $domisili): string
    {
        return match ($domisili) {
            'warga_kota' => 'Warga Kota Mojokerto',
            'non_warga' => 'Non-Warga Kota Mojokerto',
            default => 'Semua Warga (Kota & Non-Kota)',
        };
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
