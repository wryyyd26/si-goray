<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegularSlotAutoGeneratorService
{
    public const DEFAULT_QUOTA = 200;

    public const DEFAULT_SESSIONS = [
        ['08:00:00', '10:00:00'],
        ['10:00:00', '12:00:00'],
        ['12:00:00', '14:00:00'],
        ['14:00:00', '16:00:00'],
        ['16:00:00', '18:00:00'],
        ['18:00:00', '20:00:00'],
    ];

    /**
     * Memastikan bulan berjalan sudah memiliki sesi reguler aktif jika
     * bulan tersebut masih kosong sama sekali.
     *
     * @return array{created:int, dates:int, quota:int}
     */
    public function ensureCurrentMonthIfEmpty(): array
    {
        return $this->ensureMonthIfEmpty(CarbonImmutable::today()->startOfMonth());
    }

    /**
     * Membuat 6 sesi reguler standar (08:00–20:00) secara otomatis untuk bulan
     * terpilih HANYA jika bulan tersebut belum memiliki satu pun slot reguler.
     *
     * - Tanggal lampau dan tanggal yang memiliki event AKTIF dilewati.
     * - Kuota mewarisi kapasitas slot aktif terakhir yang pernah diatur admin
     *   (atau default 200 jika belum pernah ada slot sebelumnya).
     * - Admin tetap dapat mengubah kuota bulanannya kapan saja melalui
     *   "Atur Kuota Bulanan" maupun per sesi.
     *
     * @return array{created:int, dates:int, quota:int}
     */
    public function ensureMonthIfEmpty(CarbonImmutable $monthStart, ?int $quotaOverride = null): array
    {
        $monthStart = $monthStart->startOfMonth();
        $monthEnd = $monthStart->endOfMonth();
        $today = CarbonImmutable::today();

        if ($monthEnd->lt($today)) {
            return ['created' => 0, 'dates' => 0, 'quota' => 0];
        }

        $monthFirst = $monthStart->toDateString();
        $monthLast = $monthEnd->toDateString();

        // Fast-path: tidak perlu lock jika bulan ini sudah memiliki slot.
        if (DB::table('regular_slots')->whereBetween('tanggal', [$monthFirst, $monthLast])->exists()) {
            return ['created' => 0, 'dates' => 0, 'quota' => 0];
        }

        $lockName = sprintf(
            'sigoray_regular_%04d_%02d',
            (int) $monthStart->format('Y'),
            (int) $monthStart->format('m')
        );

        $mysql = DB::getDriverName() === 'mysql';
        if ($mysql) {
            $lock = DB::selectOne('SELECT GET_LOCK(?, 5) AS acquired', [$lockName]);
            if ((int) ($lock->acquired ?? 0) !== 1) {
                return ['created' => 0, 'dates' => 0, 'quota' => 0];
            }
        }

        try {
            return DB::transaction(function () use (
                $monthStart,
                $monthEnd,
                $monthFirst,
                $monthLast,
                $today,
                $quotaOverride
            ) {
                // Cek ulang di dalam lock agar aman dari race condition.
                if (DB::table('regular_slots')->whereBetween('tanggal', [$monthFirst, $monthLast])->exists()) {
                    return ['created' => 0, 'dates' => 0, 'quota' => 0];
                }

                $quota = ($quotaOverride !== null && $quotaOverride > 0)
                    ? $quotaOverride
                    : $this->resolveDefaultQuota();

                $effectiveStart = $monthStart->lt($today) ? $today : $monthStart;
                $startDate = $effectiveStart->toDateString();

                $eventDates = DB::table('event_schedules as es')
                    ->join('events as e', 'e.id', '=', 'es.event_id')
                    ->where('e.status', 'AKTIF')
                    ->whereBetween('es.tanggal', [$startDate, $monthLast])
                    ->distinct()
                    ->pluck('es.tanggal')
                    ->map(fn ($date) => substr((string) $date, 0, 10))
                    ->flip()
                    ->all();

                $newRows = [];
                $createdDates = 0;

                for ($date = $effectiveStart; $date->lte($monthEnd); $date = $date->addDay()) {
                    $dateString = $date->toDateString();
                    if (isset($eventDates[$dateString])) {
                        continue;
                    }

                    $createdDates++;

                    foreach (self::DEFAULT_SESSIONS as [$startTime, $endTime]) {
                        $newRows[] = [
                            'id' => (string) Str::uuid(),
                            'tanggal' => $dateString,
                            'jam_mulai' => $startTime,
                            'jam_selesai' => $endTime,
                            'kapasitas' => $quota,
                            'kuota_terpakai' => 0,
                            'status' => 'active',
                        ];
                    }
                }

                foreach (array_chunk($newRows, 100) as $chunk) {
                    DB::table('regular_slots')->insert($chunk);
                }

                return [
                    'created' => count($newRows),
                    'dates' => $createdDates,
                    'quota' => $quota,
                ];
            }, 3);
        } finally {
            if ($mysql) {
                DB::selectOne('SELECT RELEASE_LOCK(?) AS released', [$lockName]);
            }
        }
    }

    /**
     * Ambil kuota slot aktif terbaru sebagai bawaan bulan berikutnya,
     * atau fallback ke DEFAULT_QUOTA (200) jika belum pernah ada slot.
     */
    public function resolveDefaultQuota(): int
    {
        $latestQuota = DB::table('regular_slots')
            ->where('kapasitas', '>', 0)
            ->where(function ($query) {
                $query->where('status', 'active')
                    ->orWhereNull('status');
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai')
            ->value('kapasitas');

        $parsed = (int) ($latestQuota ?? 0);

        return $parsed > 0 ? $parsed : self::DEFAULT_QUOTA;
    }
}
