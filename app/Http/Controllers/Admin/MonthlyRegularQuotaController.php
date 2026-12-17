<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MonthlyRegularQuotaController extends Controller
{
    /**
     * Menerapkan satu nilai kuota yang sama ke setiap slot reguler aktif
     * pada bulan yang dipilih.
     *
     * Tanggal lampau dan tanggal yang memiliki event aktif tidak diubah.
     * Slot yang sudah memiliki tiket terpakai tidak boleh diturunkan
     * kapasitasnya di bawah jumlah tiket tersebut.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'month' => [
                'required',
                'string',
                'regex:/^\d{4}-(0[1-9]|1[0-2])$/',
            ],
            'quota_per_session' => [
                'required',
                'integer',
                'between:1,100000',
            ],
        ], [
            'month.regex' => 'Format bulan tidak valid.',
            'quota_per_session.required' => 'Kuota setiap sesi wajib diisi.',
            'quota_per_session.integer' => 'Kuota setiap sesi harus berupa angka bulat.',
            'quota_per_session.between' => 'Kuota setiap sesi harus antara 1 sampai 100.000 tiket.',
        ]);

        $month = $data['month'];
        $quotaPerSession = (int) $data['quota_per_session'];

        try {
            $monthStart = CarbonImmutable::createFromFormat('!Y-m', $month)
                ->startOfMonth();

            if ($monthStart->format('Y-m') !== $month) {
                throw new \InvalidArgumentException('Bulan tidak valid.');
            }
        } catch (\Throwable $exception) {
            throw ValidationException::withMessages([
                'month' => 'Bulan yang dipilih tidak valid.',
            ]);
        }

        $today = CarbonImmutable::today();
        $monthEnd = $monthStart->endOfMonth();

        if ($monthEnd->lt($today)) {
            throw ValidationException::withMessages([
                'month' => 'Kuota tidak dapat diterapkan karena bulan yang dipilih sudah berlalu.',
            ]);
        }

        // Untuk bulan berjalan, tanggal sebelum hari ini tidak disentuh.
        $effectiveStart = $monthStart->lt($today) ? $today : $monthStart;
        $startDate = $effectiveStart->toDateString();
        $endDate = $monthEnd->toDateString();

        // Gunakan lock yang sama dengan generator slot bulanan agar
        // generator dan pengaturan kuota tidak berjalan bersamaan.
        $lockName = sprintf(
            'sigoray_regular_%04d_%02d',
            (int) $monthStart->format('Y'),
            (int) $monthStart->format('m')
        );

        $mysql = DB::getDriverName() === 'mysql';

        if ($mysql) {
            $lock = DB::selectOne(
                'SELECT GET_LOCK(?, 10) AS acquired',
                [$lockName]
            );

            if ((int) ($lock->acquired ?? 0) !== 1) {
                throw ValidationException::withMessages([
                    'month' => 'Pengaturan slot bulan ini sedang diproses. Silakan coba lagi.',
                ]);
            }
        }

        try {
            $result = DB::transaction(function () use (
                $startDate,
                $endDate,
                $quotaPerSession
            ) {
                // Tanggal dengan event AKTIF dikecualikan seluruhnya.
                $eventDates = DB::table('event_schedules as es')
                    ->join('events as e', 'e.id', '=', 'es.event_id')
                    ->where('e.status', 'AKTIF')
                    ->whereBetween('es.tanggal', [$startDate, $endDate])
                    ->distinct()
                    ->pluck('es.tanggal')
                    ->map(fn ($date) => substr((string) $date, 0, 10))
                    ->values()
                    ->all();

                // Ambil seluruh slot reguler aktif yang sudah tersedia.
                // Slot nonaktif tetap nonaktif dan tidak ikut diubah.
                $query = DB::table('regular_slots')
                    ->whereBetween('tanggal', [$startDate, $endDate])
                    ->where(function ($statusQuery) {
                        $statusQuery->where('status', 'active')
                            ->orWhereNull('status');
                    })
                    ->orderBy('tanggal')
                    ->orderBy('jam_mulai')
                    ->lockForUpdate();

                if (!empty($eventDates)) {
                    $query->whereNotIn('tanggal', $eventDates);
                }

                $slots = $query->get([
                    'id',
                    'tanggal',
                    'jam_mulai',
                    'jam_selesai',
                    'kuota_terpakai',
                ]);

                if ($slots->isEmpty()) {
                    throw ValidationException::withMessages([
                        'quota_per_session' => 'Belum ada sesi reguler aktif pada tanggal yang masih berlaku. Pastikan slot reguler bulan ini sudah tersedia.',
                    ]);
                }

                // Batalkan seluruh proses jika satu saja sesi telah memakai
                // tiket melebihi kuota baru yang dimasukkan admin.
                $overCapacitySlot = $slots->first(
                    fn ($slot) => (int) $slot->kuota_terpakai > $quotaPerSession
                );

                if ($overCapacitySlot) {
                    $dateLabel = substr((string) $overCapacitySlot->tanggal, 0, 10);
                    $startTime = substr((string) $overCapacitySlot->jam_mulai, 0, 5);
                    $endTime = substr((string) $overCapacitySlot->jam_selesai, 0, 5);
                    $used = (int) $overCapacitySlot->kuota_terpakai;

                    throw ValidationException::withMessages([
                        'quota_per_session' => sprintf(
                            'Kuota %s tidak dapat diterapkan. Sesi %s–%s tanggal %s sudah memiliki %s tiket terpakai. Masukkan kuota minimal %s tiket.',
                            number_format($quotaPerSession, 0, ',', '.'),
                            $startTime,
                            $endTime,
                            $dateLabel,
                            number_format($used, 0, ',', '.'),
                            number_format($used, 0, ',', '.')
                        ),
                    ]);
                }

                // Satu nilai yang sama diterapkan ke setiap slot aktif.
                DB::table('regular_slots')
                    ->whereIn('id', $slots->pluck('id')->all())
                    ->update([
                        'kapasitas' => $quotaPerSession,
                    ]);

                return [
                    'updated_sessions' => $slots->count(),
                    'updated_dates' => $slots
                        ->pluck('tanggal')
                        ->map(fn ($date) => substr((string) $date, 0, 10))
                        ->unique()
                        ->count(),
                ];
            }, 3);
        } finally {
            if ($mysql) {
                DB::selectOne(
                    'SELECT RELEASE_LOCK(?) AS released',
                    [$lockName]
                );
            }
        }

        $message = sprintf(
            'Kuota %s tiket per sesi berhasil diterapkan pada %s sesi di %s tanggal. Tanggal lampau dan tanggal dengan event aktif tidak diubah.',
            number_format($quotaPerSession, 0, ',', '.'),
            number_format($result['updated_sessions'], 0, ',', '.'),
            number_format($result['updated_dates'], 0, ',', '.')
        );

        return redirect()
            ->route('admin.reguler.index', ['month' => $month])
            ->with('success', $message);
    }
}
