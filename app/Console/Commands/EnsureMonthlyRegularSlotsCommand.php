<?php

namespace App\Console\Commands;

use App\Services\RegularSlotAutoGeneratorService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class EnsureMonthlyRegularSlotsCommand extends Command
{
    protected $signature = 'reguler:ensure-monthly-slots
        {--month= : Bulan target format YYYY-MM (default bulan berjalan)}
        {--quota= : Override kuota per sesi (opsional)}';

    protected $description = 'Otomatis membuat 6 sesi reguler aktif (08:00–20:00) jika bulan target masih kosong.';

    public function handle(RegularSlotAutoGeneratorService $service): int
    {
        $monthOption = $this->option('month');
        $quotaOption = $this->option('quota');

        if ($monthOption !== null && $monthOption !== '') {
            if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $monthOption)) {
                $this->error('Format --month harus YYYY-MM.');

                return self::FAILURE;
            }
            $monthStart = CarbonImmutable::createFromFormat('!Y-m', (string) $monthOption)->startOfMonth();
        } else {
            $monthStart = CarbonImmutable::today()->startOfMonth();
        }

        $quotaOverride = null;
        if ($quotaOption !== null && $quotaOption !== '') {
            $parsed = (int) $quotaOption;
            if ($parsed < 1 || $parsed > 100000) {
                $this->error('Nilai --quota harus antara 1 sampai 100000.');

                return self::FAILURE;
            }
            $quotaOverride = $parsed;
        }

        $result = $service->ensureMonthIfEmpty($monthStart, $quotaOverride);

        if ($result['created'] > 0) {
            $this->info(sprintf(
                'Berhasil membuat %d sesi reguler pada %d tanggal untuk %s (kuota %d/sesi).',
                $result['created'],
                $result['dates'],
                $monthStart->format('Y-m'),
                $result['quota']
            ));
        } else {
            $this->line(sprintf(
                'Bulan %s sudah memiliki slot reguler atau tidak ada tanggal yang perlu dibuat.',
                $monthStart->format('Y-m')
            ));
        }

        return self::SUCCESS;
    }
}
