<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MonthlyRegularQuotaController extends Controller
{
    private const DEFAULT_SESSIONS = [
        ['08:00:00', '10:00:00'],
        ['10:00:00', '12:00:00'],
        ['12:00:00', '14:00:00'],
        ['14:00:00', '16:00:00'],
        ['16:00:00', '18:00:00'],
        ['18:00:00', '20:00:00'],
    ];

    /**
     * Menerapkan satu nilai kuota yang sama ke setiap slot reguler aktif
     * pada bulan yang dipilih. Jika tanggal yang masih berlaku belum memiliki
     * slot reguler, sistem otomatis membuatkan 6 sesi standar (08:00–20:00).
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
                $effectiveStart,
                $monthEnd,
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
                $eventDateSet = array_flip($eventDates);

                // Ambil seluruh slot yang sudah ada pada tanggal non-event
                // agar slot nonaktif tetap terjaga dan tanggal kosong dapat dibuatkan sesi.
                $allQuery = DB::table('regular_slots')
                    ->whereBetween('tanggal', [$startDate, $endDate])
                    ->orderBy('tanggal')
                    ->orderBy('jam_mulai')
                    ->lockForUpdate();

                if (!empty($eventDates)) {
                    $allQuery->whereNotIn('tanggal', $eventDates);
                }

                $existingSlots = $allQuery->get([
                    'id',
                    'tanggal',
                    'jam_mulai',
                    'jam_selesai',
                    'kuota_terpakai',
                    'status',
                ]);

                $existingDateSet = $existingSlots
                    ->pluck('tanggal')
                    ->map(fn ($date) => substr((string) $date, 0, 10))
                    ->unique()
                    ->flip()
                    ->all();

                $activeSlots = $existingSlots->filter(
                    fn ($slot) => $slot->status === null || $slot->status === 'active'
                )->values();

                // Batalkan seluruh proses jika satu saja sesi aktif telah memakai
                // tiket melebihi kuota baru yang dimasukkan admin.
                $overCapacitySlot = $activeSlots->first(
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

                // Siapkan 6 sesi standar (08:00–20:00) untuk tanggal valid yang belum punya slot.
                $newRows = [];
                $createdDates = [];

                for ($date = $effectiveStart; $date->lte($monthEnd); $date = $date->addDay()) {
                    $dateString = $date->toDateString();

                    if (isset($eventDateSet[$dateString]) || isset($existingDateSet[$dateString])) {
                        continue;
                    }

                    $createdDates[$dateString] = true;

                    foreach (self::DEFAULT_SESSIONS as [$startTime, $endTime]) {
                        $newRows[] = [
                            'id' => (string) Str::uuid(),
                            'tanggal' => $dateString,
                            'jam_mulai' => $startTime,
                            'jam_selesai' => $endTime,
                            'kapasitas' => $quotaPerSession,
                            'kuota_terpakai' => 0,
                            'status' => 'active',
                        ];
                    }
                }

                if ($activeSlots->isEmpty() && empty($newRows)) {
                    throw ValidationException::withMessages([
                        'quota_per_session' => 'Tidak ada tanggal reguler yang dapat diperbarui pada bulan ini (semua tanggal yang masih berlaku sudah terisi event aktif atau seluruh sesinya nonaktif).',
                    ]);
                }

                if ($activeSlots->isNotEmpty()) {
                    DB::table('regular_slots')
                        ->whereIn('id', $activeSlots->pluck('id')->all())
                        ->update([
                            'kapasitas' => $quotaPerSession,
                        ]);
                }

                if (!empty($newRows)) {
                    foreach (array_chunk($newRows, 100) as $chunk) {
                        DB::table('regular_slots')->insert($chunk);
                    }
                }

                $updatedDateSet = $activeSlots
                    ->pluck('tanggal')
                    ->map(fn ($date) => substr((string) $date, 0, 10))
                    ->unique()
                    ->flip()
                    ->all();

                $affectedDates = count($updatedDateSet + $createdDates);

                return [
                    'updated_sessions' => $activeSlots->count(),
                    'created_sessions' => count($newRows),
                    'affected_dates' => $affectedDates,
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

        if ($result['created_sessions'] > 0 && $result['updated_sessions'] === 0) {
            $message = sprintf(
                'Berhasil membuat %s sesi reguler aktif (08:00–20:00) pada %s tanggal dengan kuota %s tiket per sesi. Tanggal lampau dan tanggal event aktif dilewati.',
                number_format($result['created_sessions'], 0, ',', '.'),
                number_format($result['affected_dates'], 0, ',', '.'),
                number_format($quotaPerSession, 0, ',', '.')
            );
        } elseif ($result['created_sessions'] > 0) {
            $message = sprintf(
                'Kuota %s tiket per sesi diterapkan: %s sesi diperbarui dan %s sesi baru dibuat di %s tanggal. Tanggal lampau dan tanggal dengan event aktif tidak diubah.',
                number_format($quotaPerSession, 0, ',', '.'),
                number_format($result['updated_sessions'], 0, ',', '.'),
                number_format($result['created_sessions'], 0, ',', '.'),
                number_format($result['affected_dates'], 0, ',', '.')
            );
        } else {
            $message = sprintf(
                'Kuota %s tiket per sesi berhasil diterapkan pada %s sesi di %s tanggal. Tanggal lampau dan tanggal dengan event aktif tidak diubah.',
                number_format($quotaPerSession, 0, ',', '.'),
                number_format($result['updated_sessions'], 0, ',', '.'),
                number_format($result['affected_dates'], 0, ',', '.')
            );
        }

        return redirect()
            ->route('admin.reguler.index', ['month' => $month])
            ->with('success', $message);
    }
}
