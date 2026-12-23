<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TariffReference;
use App\Services\RegularSlotAutoGeneratorService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegularSlotController extends Controller
{
    /**
     * Menampilkan kalender dan ringkasan tiket reguler untuk bulan terpilih.
     */
    public function index(Request $request)
    {
        $month = $request->query('month', now()->format('Y-m'));

        if (
            !is_string($month) ||
            !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)
        ) {
            $month = now()->format('Y-m');
        }

        try {
            $calendarMonth = CarbonImmutable::createFromFormat('!Y-m', $month)
                ->startOfMonth();

            if ($calendarMonth->format('Y-m') !== $month) {
                throw new \InvalidArgumentException('Format bulan tidak valid.');
            }
        } catch (\Throwable $exception) {
            $calendarMonth = CarbonImmutable::now()->startOfMonth();
            $month = $calendarMonth->format('Y-m');
        }

        $monthKey = $calendarMonth->format('Y-m');
        $monthStart = $calendarMonth->toDateString();
        $monthEnd = $calendarMonth->endOfMonth()->toDateString();

        // Otomatis buat 6 sesi reguler bulan berjalan jika bulan ini masih kosong.
        if ($monthKey === now()->format('Y-m')) {
            app(RegularSlotAutoGeneratorService::class)->ensureCurrentMonthIfEmpty();
        }

        // Ambil slot hanya untuk bulan yang sedang ditampilkan.
        $slots = DB::table('regular_slots')
            ->whereBetween('tanggal', [$monthStart, $monthEnd])
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get()
            ->map(function ($slot) {
                return [
                    'id' => (string) $slot->id,
                    'date' => substr((string) $slot->tanggal, 0, 10),
                    'start_time' => substr((string) $slot->jam_mulai, 0, 5),
                    'end_time' => substr((string) $slot->jam_selesai, 0, 5),
                    'quota' => (int) $slot->kapasitas,
                    'used' => (int) $slot->kuota_terpakai,
                    'status' => $slot->status ?? 'active',
                ];
            });

        $activeRegularTariff = TariffReference::query()
            ->where('jenis_pengunjung', 'UMUM')
            ->whereNull('event_id')
            ->where('aktif', true)
            ->whereDate('berlaku_mulai', '<=', today())
            ->orderByDesc('berlaku_mulai')
            ->first();

        $nonWargaPrice = $activeRegularTariff
            ? (int) $activeRegularTariff->nominal
            : null;

        // Ambil semua jadwal event aktif beserta kuota, terjual, deskripsi, dan tarif Non-Warga (UMUM).
        // Satu tanggal event menutup penjualan reguler untuk seluruh tanggal tersebut.
        $rawEventSchedules = DB::table('event_schedules as es')
            ->join('events as e', 'e.id', '=', 'es.event_id')
            ->where('e.status', 'AKTIF')
            ->whereBetween('es.tanggal', [$monthStart, $monthEnd])
            ->orderBy('es.tanggal')
            ->orderBy('es.jam_mulai')
            ->get([
                'es.tanggal',
                'es.event_id',
                'es.jam_mulai',
                'es.jam_selesai',
                'es.kapasitas',
                'es.kuota_terpakai',
                'e.nama_event',
                'e.deskripsi',
                'e.status',
            ]);

        $eventIds = $rawEventSchedules->pluck('event_id')->unique()->values();
        $eventTariffsByEvent = $eventIds->isNotEmpty()
            ? TariffReference::query()
                ->whereIn('event_id', $eventIds)
                ->where('jenis_pengunjung', 'UMUM')
                ->where('aktif', true)
                ->whereDate('berlaku_mulai', '<=', today())
                ->orderByDesc('berlaku_mulai')
                ->get()
                ->groupBy('event_id')
            : collect();

        $eventSchedules = $rawEventSchedules
            ->map(function ($event) use ($eventTariffsByEvent, $activeRegularTariff) {
                $eventTariff = $eventTariffsByEvent->get($event->event_id)?->first()
                    ?? $activeRegularTariff;

                return [
                    'tanggal' => substr((string) $event->tanggal, 0, 10),
                    'event_id' => (string) $event->event_id,
                    'jam_mulai' => (string) $event->jam_mulai,
                    'jam_selesai' => (string) $event->jam_selesai,
                    'nama_event' => (string) $event->nama_event,
                    'deskripsi' => $event->deskripsi,
                    'status' => (string) $event->status,
                    'kuota' => (int) $event->kapasitas,
                    'quota' => (int) $event->kapasitas,
                    'terjual' => (int) $event->kuota_terpakai,
                    'sold' => (int) $event->kuota_terpakai,
                    'tariff' => $eventTariff !== null ? (float) $eventTariff->nominal : null,
                ];
            })
            ->groupBy('tanggal');

        $eventDays = $eventSchedules->keys()->flip();

        // Ringkasan tidak menghitung slot reguler pada tanggal yang sudah
        // diambil alih oleh event aktif.
        $summarySlots = $slots->reject(
            fn($slot) => $eventDays->has($slot['date'])
        );

        $totalQuota = (int) $summarySlots->sum('quota');
        $totalUsed = (int) $summarySlots->sum('used');
        $totalAvailable = max(0, $totalQuota - $totalUsed);

        $slotsByDate = $slots->groupBy('date');

        // Bentuk kalender dengan awal minggu hari Senin.
        $calendarCells = [];
        $leadingDays = $calendarMonth->dayOfWeekIso - 1;

        for ($i = 0; $i < $leadingDays; $i++) {
            $calendarCells[] = null;
        }

        for ($day = 1; $day <= $calendarMonth->daysInMonth; $day++) {
            $date = $calendarMonth->day($day)->toDateString();

            $cell = [
                'date' => $date,
                'day' => $day,
                'slots' => $slotsByDate->get($date, collect())->values(),
                'events' => $eventSchedules->get($date, collect())->values(),
            ];

            if ($eventSchedules->has($date)) {
                $cell['type'] = 'EVENT';
                // Data slot tetap ada di database, hanya disembunyikan dari
                // tampilan reguler karena tanggal tersebut merupakan hari event.
                $cell['slots'] = collect();
            }

            $calendarCells[] = $cell;
        }

        $selectedDate = $request->query('date');

        if ($selectedDate !== null) {
            try {
                if (
                    !is_string($selectedDate) ||
                    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate) ||
                    CarbonImmutable::createFromFormat('!Y-m-d', $selectedDate)->format('Y-m-d') !== $selectedDate ||
                    !str_starts_with($selectedDate, $monthKey . '-')
                ) {
                    $selectedDate = null;
                }
            } catch (\Throwable $exception) {
                $selectedDate = null;
            }
        }

        $selectedSlots = $selectedDate
            ? $slotsByDate->get($selectedDate, collect())->values()
            : collect();

        if ($selectedDate && $eventSchedules->has($selectedDate)) {
            $selectedSlots = collect();
        }

        $previousMonth = $calendarMonth->subMonth()->format('Y-m');
        $nextMonth = $calendarMonth->addMonth()->format('Y-m');
        $calendarMonthLabel = $calendarMonth->locale('id')->translatedFormat('F Y');

        return view('admin.reguler.tiket-reguler', [
            'slots' => $slots,
            'totalQuota' => $totalQuota,
            'totalUsed' => $totalUsed,
            'totalAvailable' => $totalAvailable,
            'totalRemaining' => $totalAvailable,
            'previousMonth' => $previousMonth,
            'nextMonth' => $nextMonth,
            'calendarMonthLabel' => $calendarMonthLabel,
            'monthKey' => $monthKey,
            'calendarCells' => $calendarCells,
            'selectedDate' => $selectedDate,
            'selectedSlots' => $selectedSlots,
            'nonWargaPrice' => $nonWargaPrice,
        ]);
    }

    /**
     * Menyimpan slot reguler baru.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'quota' => ['required', 'integer', 'between:1,100000'],
        ]);

        $start = $data['start_time'] . ':00';
        $end = $data['end_time'] . ':00';

        $eventConflict = DB::table('event_schedules as es')
            ->join('events as e', 'e.id', '=', 'es.event_id')
            ->where('e.status', 'AKTIF')
            ->whereDate('es.tanggal', $data['date'])
            ->where('es.jam_mulai', '<', $end)
            ->where('es.jam_selesai', '>', $start)
            ->exists();

        if ($eventConflict) {
            return back()->withInput()->withErrors([
                'start_time' => 'Jadwal reguler tidak boleh bertabrakan dengan jadwal event aktif.',
            ]);
        }

        $regularConflict = DB::table('regular_slots')
            ->whereDate('tanggal', $data['date'])
            ->where('jam_mulai', '<', $end)
            ->where('jam_selesai', '>', $start)
            ->exists();

        if ($regularConflict) {
            return back()->withInput()->withErrors([
                'start_time' => 'Jadwal reguler bertabrakan dengan slot yang sudah tersedia.',
            ]);
        }

        DB::table('regular_slots')->insert([
            'id' => (string) Str::uuid(),
            'tanggal' => $data['date'],
            'jam_mulai' => $start,
            'jam_selesai' => $end,
            'kapasitas' => (int) $data['quota'],
            'kuota_terpakai' => 0,
            'status' => 'active',
        ]);

        return redirect()
            ->route('admin.reguler.index', [
                'month' => substr($data['date'], 0, 7),
                'date' => $data['date'],
            ])
            ->with('success', 'Slot reguler berhasil ditambahkan.');
    }

    /**
     * Kompatibilitas route lama yang menggunakan tanggal.
     */
    public function edit(string $date)
    {
        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $date)->toDateString();
        } catch (\Throwable $exception) {
            abort(404, 'Tanggal slot tidak valid.');
        }

        $slots = DB::table('regular_slots')
            ->whereDate('tanggal', $date)
            ->orderBy('jam_mulai')
            ->get(['id']);

        if ($slots->isEmpty()) {
            abort(404, 'Jadwal tiket reguler tidak ditemukan.');
        }

        if ($slots->count() > 1) {
            return redirect()
                ->route('admin.reguler.index', [
                    'month' => substr($date, 0, 7),
                    'date' => $date,
                ])
                ->with('error', 'Tanggal ini memiliki beberapa sesi. Pilih sesi melalui popup Detail Slot Reguler.');
        }

        return $this->editById((string) $slots->first()->id);
    }

    /**
     * Kompatibilitas update route lama berbasis tanggal.
     */
    public function update(Request $request, string $date)
    {
        $slot = DB::table('regular_slots')
            ->whereDate('tanggal', $date)
            ->orderBy('jam_mulai')
            ->first();

        if (!$slot) {
            abort(404, 'Jadwal tiket reguler tidak ditemukan.');
        }

        $request->merge(['slot_id' => $slot->id]);

        return $this->updateById($request, (string) $slot->id);
    }

    /**
     * Menampilkan form pengaturan satu sesi berdasarkan UUID.
     */
    public function editById(string $slotId)
    {
        $record = DB::table('regular_slots')
            ->where('id', $slotId)
            ->first();

        if (!$record) {
            abort(404, 'Slot reguler tidak ditemukan.');
        }

        $slot = [
            'id' => (string) $record->id,
            'date' => substr((string) $record->tanggal, 0, 10),
            'start_time' => substr((string) $record->jam_mulai, 0, 5),
            'end_time' => substr((string) $record->jam_selesai, 0, 5),
            'quota' => (int) $record->kapasitas,
            'used' => (int) $record->kuota_terpakai,
            'status' => $record->status ?? 'active',
        ];

        return view('admin.reguler.update-slot', ['slot' => $slot]);
    }

    /**
     * Memperbarui satu sesi berdasarkan UUID.
     */
    public function updateById(Request $request, string $slotId)
    {
        $data = $request->validate([
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'quota' => ['required', 'integer', 'between:0,100000'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $startParts = array_map('intval', explode(':', $data['start_time']));
        $endParts = array_map('intval', explode(':', $data['end_time']));
        $startMinutes = ($startParts[0] * 60) + $startParts[1];
        $endMinutes = ($endParts[0] * 60) + $endParts[1];

        if ($endMinutes - $startMinutes !== 120) {
            throw ValidationException::withMessages([
                'end_time' => 'Durasi setiap slot harus tepat 2 jam.',
            ]);
        }

        $date = null;

        $slotDate = DB::transaction(function () use ($slotId, $data) {

            $record = DB::table('regular_slots')
                ->where('id', $slotId)
                ->lockForUpdate()
                ->first();

            if (!$record) {
                abort(404, 'Slot reguler tidak ditemukan.');
            }

            // Kuota tidak boleh di bawah jumlah terpakai.
            if ((int) $data['quota'] < (int) $record->kuota_terpakai) {
                throw ValidationException::withMessages([
                    'quota' => 'Kuota tidak boleh lebih kecil dari jumlah pengunjung terdaftar.',
                ]);
            }

            $oldStart = substr((string) $record->jam_mulai, 0, 5);
            $oldEnd = substr((string) $record->jam_selesai, 0, 5);

            $timeChanged = $oldStart !== $data['start_time']
                || $oldEnd !== $data['end_time'];

            if ($timeChanged) {
                $hasBookings = DB::table('bookings')
                    ->where('regular_slot_id', $record->id)
                    ->exists();

                if ($hasBookings) {
                    throw ValidationException::withMessages([
                        'start_time' => 'Jam tidak dapat diubah karena slot sudah memiliki booking.',
                    ]);
                }
            }

            $conflict = DB::table('regular_slots')
                ->where('id', '!=', $record->id)
                ->whereDate('tanggal', $record->tanggal)
                ->where('jam_mulai', '<', $data['end_time'] . ':00')
                ->where('jam_selesai', '>', $data['start_time'] . ':00')
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages([
                    'start_time' => 'Jam bertabrakan dengan slot reguler lain pada tanggal yang sama.',
                ]);
            }

            DB::table('regular_slots')
                ->where('id', $record->id)
                ->update([
                    'jam_mulai' => $data['start_time'] . ':00',
                    'jam_selesai' => $data['end_time'] . ':00',
                    'kapasitas' => $data['quota'],
                    'status' => $data['status'],
                ]);

            // Ambil tanggal dari record slot yang sedang diperbarui.
            return substr((string) $record->tanggal, 0, 10);
        }, 3);

        return redirect()
            ->route('admin.reguler.index', [
                'month' => substr($slotDate, 0, 7),
                'date' => $slotDate,
            ])
            ->with('success', 'Pengaturan slot berhasil diperbarui.');
    }
}
