<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventSchedule;
use App\Models\TariffReference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class EventController extends Controller
{
    private const DEFAULT_QUOTA = 200;
    private const MAX_QUOTA = 200;

    /**
     * Menampilkan daftar event.
     */
    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'in:sport,seni,hiburan,event'],
        ]);

        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('category', ''));
        $escapedSearch = addcslashes($search, '%_\\');

        $eventModels = Event::query()
            ->with([
                'schedules' => function ($query) {
                    $query->orderBy('tanggal')
                        ->orderBy('jam_mulai');
                },
            ])
            ->when($search !== '', function ($query) use ($escapedSearch) {
                $query->where(function ($subQuery) use ($escapedSearch) {
                    $subQuery
                        ->where('nama_event', 'like', "%{$escapedSearch}%")
                        ->orWhere('deskripsi', 'like', "%{$escapedSearch}%");
                });
            })
            ->when($category !== '', function ($query) use ($category) {
                $query->where('category', $category);
            })
            ->orderBy('nama_event')
            ->get();

        $eventIds = $eventModels->pluck('id');

        $tariffsByEvent = TariffReference::query()
            ->whereIn('event_id', $eventIds)
            ->where('jenis_pengunjung', 'UMUM')
            ->where('aktif', true)
            ->whereDate('berlaku_mulai', '<=', today())
            ->orderByDesc('berlaku_mulai')
            ->orderByDesc('id')
            ->get()
            ->groupBy('event_id');

        $wargaTariffsByEvent = TariffReference::query()
            ->whereIn('event_id', $eventIds)
            ->where('jenis_pengunjung', 'WARGA_KOTA')
            ->where('aktif', true)
            ->whereDate('berlaku_mulai', '<=', today())
            ->orderByDesc('berlaku_mulai')
            ->orderByDesc('id')
            ->get()
            ->groupBy('event_id');

        $tarifUmumDefault = TariffReference::query()
            ->whereNull('event_id')
            ->where('jenis_pengunjung', 'UMUM')
            ->where('aktif', true)
            ->whereDate('berlaku_mulai', '<=', today())
            ->orderByDesc('berlaku_mulai')
            ->orderByDesc('id')
            ->first();

        $events = $eventModels->map(
            function (Event $event) use (
                $tariffsByEvent,
                $wargaTariffsByEvent,
                $tarifUmumDefault
            ) {
                $schedule = $event->schedules->first();

                $tariff = $tariffsByEvent
                    ->get($event->id, collect())
                    ->first();

                $wargaTariff = $wargaTariffsByEvent
                    ->get($event->id, collect())
                    ->first();

                $nonWargaAmount = (float) ($tariff?->nominal
                    ?? $tarifUmumDefault?->nominal
                    ?? 0);

                $wargaAmount = $wargaTariff
                    ? max(0.0, (float) $wargaTariff->nominal)
                    : 0.0;

                $wargaDiscountPercent = (
                    $wargaAmount > 0
                    && $nonWargaAmount > $wargaAmount
                )
                    ? (int) round((($nonWargaAmount - $wargaAmount) / $nonWargaAmount) * 100)
                    : 0;

                $statusLabel = 'Tidak Aktif';

                if ($event->status === 'AKTIF') {
                    $statusLabel = $schedule
                        && $schedule->tanggal->gt(today())
                        ? 'Mendatang'
                        : 'Aktif';
                }

                return [
                    'id' => $event->id,
                    'name' => $event->nama_event,
                    'category' => $event->category,
                    'description' => $event->deskripsi,
                    'poster' => $event->gambar,

                    'date' => $schedule?->tanggal
                        ?->format('Y-m-d')
                        ?? today()->toDateString(),

                    'start_time' => $schedule
                        ? substr((string) $schedule->jam_mulai, 0, 5)
                        : '--:--',

                    'end_time' => $schedule
                        ? substr((string) $schedule->jam_selesai, 0, 5)
                        : '--:--',

                    'tariff' => $this->normalizeTariffNumber($nonWargaAmount),
                    'warga_tariff' => $this->normalizeTariffNumber($wargaAmount),
                    'warga_discount_percent' => $wargaDiscountPercent,

                    'quota' => $schedule?->kapasitas
                        ?? self::DEFAULT_QUOTA,

                    'sold' => $event->schedules->sum(
                        'kuota_terpakai'
                    ),

                    'status' => $statusLabel,
                ];
            }
        );

        $categoryCounts = array_merge(
            [
                'sport' => 0,
                'seni' => 0,
                'hiburan' => 0,
                'event' => 0,
            ],
            Event::query()
                ->select('category', DB::raw('COUNT(*) as total'))
                ->groupBy('category')
                ->pluck('total', 'category')
                ->map(fn ($count) => (int) $count)
                ->all()
        );

        return view('admin.event.index', [
            'events' => $events,
            'search' => $search,
            'categoryCounts' => $categoryCounts,
            'totalEvents' => Event::count(),

            'totalActiveEvents' => Event::where(
                'status',
                'AKTIF'
            )->count(),

            'totalUpcomingEvents' => Event::where(
                'status',
                'AKTIF'
            )->whereHas('schedules', function ($query) {
                $query->whereDate('tanggal', '>', today());
            })->count(),

            'totalTicketsSold' => (int) EventSchedule::sum(
                'kuota_terpakai'
            ),
        ]);
    }

    /**
     * Form tambah event.
     */
    public function create()
    {
        return view('admin.event.create', [
            'defaultQuota' => self::DEFAULT_QUOTA,
        ]);
    }

    /**
     * Simpan event, jadwal, dan tarif (Non-Warga & Warga Kota).
     */
    public function store(Request $request)
    {
        $data = $this->validateEvent($request, true);
        $wargaTariffAmount = $this->resolveWargaTariffAmount($data);

        $posterPath = $request->hasFile('poster')
            ? $request->file('poster')->store(
                'event-posters',
                'public'
            )
            : null;

        try {
            DB::transaction(function () use ($data, $posterPath, $wargaTariffAmount) {
                $this->assertNoScheduleConflict(
                    $data['date'],
                    $data['start_time'],
                    $data['end_time']
                );

                $event = Event::create([
                    'nama_event' => $data['name'],
                    'deskripsi' => $data['description'] ?? null,
                    'gambar' => $posterPath,
                    'category' => $data['category'],
                    'status' => 'AKTIF',
                ]);

                $event->schedules()->create([
                    'tanggal' => $data['date'],
                    'jam_mulai' => $data['start_time'],
                    'jam_selesai' => $data['end_time'],
                    'kapasitas' => (int) $data['quota'],
                    'kuota_terpakai' => 0,
                ]);

                TariffReference::create([
                    'event_id' => $event->id,
                    'jenis_pengunjung' => 'UMUM',
                    'nominal' => $data['tariff'],
                    'berlaku_mulai' => today()->toDateString(),
                    'aktif' => true,
                ]);

                TariffReference::create([
                    'event_id' => $event->id,
                    'jenis_pengunjung' => 'WARGA_KOTA',
                    'nominal' => $wargaTariffAmount,
                    'berlaku_mulai' => today()->toDateString(),
                    'aktif' => true,
                ]);
            });
        } catch (Throwable $exception) {
            if ($posterPath) {
                Storage::disk('public')->delete($posterPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.events.index')
            ->with(
                'success',
                'Event berhasil disimpan dengan kuota '
                    . $data['quota']
                    . ' tiket.'
            );
    }

    /**
     * Form edit event.
     */
    public function edit(Event $event)
    {
        $schedule = $event->schedules()
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->first();

        $tariff = $this->activeEventTariff($event, 'UMUM');

        if (!$tariff) {
            $tariff = TariffReference::query()
                ->whereNull('event_id')
                ->where('jenis_pengunjung', 'UMUM')
                ->where('aktif', true)
                ->whereDate('berlaku_mulai', '<=', today())
                ->orderByDesc('berlaku_mulai')
                ->orderByDesc('created_at')
                ->first();
        }

        $wargaTariff = $this->activeEventTariff($event, 'WARGA_KOTA');
        $wargaTariffAmount = $this->normalizeTariffNumber(
            $wargaTariff ? max(0.0, (float) $wargaTariff->nominal) : 0
        );
        $wargaTariffMode = $wargaTariffAmount > 0 ? 'discount' : 'free';

        return view('admin.event.edit', [
            'event' => [
                'id' => $event->id,
                'name' => $event->nama_event,
                'description' => $event->deskripsi,
                'poster' => $event->gambar,
                'category' => $event->category,

                'date' => $schedule?->tanggal
                    ?->format('Y-m-d')
                    ?? today()->toDateString(),

                'start_time' => $schedule
                    ? substr((string) $schedule->jam_mulai, 0, 5)
                    : '08:00',

                'end_time' => $schedule
                    ? substr((string) $schedule->jam_selesai, 0, 5)
                    : '16:00',

                'quota' => $schedule?->kapasitas
                    ?? self::DEFAULT_QUOTA,

                'sold' => $schedule?->kuota_terpakai ?? 0,

                'tariff' => $this->normalizeTariffNumber($tariff?->nominal ?? 0),
                'warga_tariff' => $wargaTariffAmount,
                'warga_tariff_mode' => $wargaTariffMode,
            ],
        ]);
    }

    /**
     * Update event tanpa mengganggu booking yang ada.
     */
    public function update(Request $request, Event $event)
    {
        $data = $this->validateEvent($request, false);
        $wargaTariffAmount = $this->resolveWargaTariffAmount($data);

        $oldPosterPath = $event->gambar;

        $newPosterPath = $request->hasFile('poster')
            ? $request->file('poster')->store(
                'event-posters',
                'public'
            )
            : null;

        try {
            DB::transaction(function () use (
                $event,
                $data,
                $newPosterPath,
                $wargaTariffAmount
            ) {
                $schedule = $event->schedules()
                    ->orderBy('tanggal')
                    ->orderBy('jam_mulai')
                    ->lockForUpdate()
                    ->first();

                if ($schedule) {
                    // Jangan menurunkan kapasitas di bawah tiket terpakai.
                    if (
                        (int) $data['quota']
                        < (int) $schedule->kuota_terpakai
                    ) {
                        throw ValidationException::withMessages([
                            'quota' => 'Kuota tidak boleh lebih kecil '
                                . 'daripada jumlah tiket yang sudah terpakai.',
                        ]);
                    }

                    $sameDate = $schedule->tanggal->format('Y-m-d')
                        === $data['date'];

                    $sameStart = substr(
                        (string) $schedule->jam_mulai,
                        0,
                        5
                    ) === $data['start_time'];

                    $sameEnd = substr(
                        (string) $schedule->jam_selesai,
                        0,
                        5
                    ) === $data['end_time'];

                    $scheduleChanged = !(
                        $sameDate && $sameStart && $sameEnd
                    );

                    // Jadwal yang sudah memiliki booking tidak boleh digeser.
                    if (
                        $scheduleChanged
                        && $schedule->bookings()->exists()
                    ) {
                        throw ValidationException::withMessages([
                            'date' => 'Tanggal atau jam event tidak dapat '
                                . 'diubah karena sudah memiliki booking.',
                        ]);
                    }
                } else {
                    $scheduleChanged = true;
                }

                // Konflik hanya perlu diperiksa jika jadwal berubah.
                if ($scheduleChanged) {
                    $this->assertNoScheduleConflict(
                        $data['date'],
                        $data['start_time'],
                        $data['end_time'],
                        $schedule?->id
                    );
                }

                $event->update([
                    'nama_event' => $data['name'],
                    'deskripsi' => $data['description'] ?? null,
                    'gambar' => $newPosterPath ?: $event->gambar,
                    'category' => $data['category'],
                ]);

                if ($schedule) {
                    $schedule->update([
                        'tanggal' => $data['date'],
                        'jam_mulai' => $data['start_time'],
                        'jam_selesai' => $data['end_time'],
                        'kapasitas' => (int) $data['quota'],
                    ]);
                } else {
                    $event->schedules()->create([
                        'tanggal' => $data['date'],
                        'jam_mulai' => $data['start_time'],
                        'jam_selesai' => $data['end_time'],
                        'kapasitas' => (int) $data['quota'],
                        'kuota_terpakai' => 0,
                    ]);
                }

                $this->saveEventTariff(
                    $event,
                    $data['tariff'],
                    'UMUM'
                );

                $this->saveEventTariff(
                    $event,
                    $wargaTariffAmount,
                    'WARGA_KOTA'
                );
            });
        } catch (Throwable $exception) {
            if ($newPosterPath) {
                Storage::disk('public')->delete($newPosterPath);
            }

            throw $exception;
        }

        if (
            $newPosterPath
            && $oldPosterPath
            && Storage::disk('public')->exists($oldPosterPath)
        ) {
            Storage::disk('public')->delete($oldPosterPath);
        }

        return redirect()
            ->route('admin.events.index')
            ->with(
                'success',
                'Informasi, jadwal, dan tarif event berhasil diperbarui.'
            );
    }

    /**
     * Validasi form event.
     */
    private function validateEvent(
        Request $request,
        bool $requireFutureDate
    ): array {
        $dateRules = ['required', 'date_format:Y-m-d'];

        if ($requireFutureDate) {
            $dateRules[] = 'after_or_equal:today';
        }

        $wargaMode = (string) $request->input('warga_tariff_mode', 'free');

        $wargaTariffRules = $wargaMode === 'discount'
            ? ['required', 'numeric', 'min:1', 'max:999999999', 'lte:tariff']
            : ['nullable', 'numeric', 'min:0', 'max:999999999'];

        return $request->validate(
            [
                'name' => [
                    'required',
                    'string',
                    'max:150',
                ],

                'description' => [
                    'nullable',
                    'string',
                    'max:2000',
                ],

                'poster' => [
                    'nullable',
                    'image',
                    'mimes:jpg,jpeg,png,webp',
                    'max:2048',
                ],

                'date' => $dateRules,

                'start_time' => [
                    'required',
                    'date_format:H:i',
                ],

                'end_time' => [
                    'required',
                    'date_format:H:i',
                    'after:start_time',
                ],

                'quota' => [
                    'required',
                    'integer',
                    'min:1',
                    'max:' . self::MAX_QUOTA,
                ],

                'tariff' => [
                    'required',
                    'numeric',
                    'min:0',
                    'max:999999999',
                ],

                'warga_tariff_mode' => [
                    'nullable',
                    'string',
                    'in:free,discount',
                ],

                'warga_tariff' => $wargaTariffRules,

                'category' => [
                    'required',
                    'string',
                    'in:sport,seni,hiburan,event',
                ],
            ],
            [
                'warga_tariff.required' => 'Nominal tarif khusus Warga Kota wajib diisi jika memilih mode Berbayar / Diskon.',
                'warga_tariff.min' => 'Nominal tarif khusus Warga Kota minimal Rp 1. Gunakan mode Gratis (Rp 0) jika event gratis untuk Warga Kota.',
                'warga_tariff.lte' => 'Tarif Warga Kota Mojokerto tidak boleh melebihi tarif Non-Warga.',
            ]
        );
    }

    /**
     * Tentukan nominal tarif khusus Warga Kota berdasarkan mode yang dipilih.
     */
    private function resolveWargaTariffAmount(array $data): int|float
    {
        if (($data['warga_tariff_mode'] ?? 'free') !== 'discount') {
            return 0;
        }

        return $this->normalizeTariffNumber(
            max(0.0, (float) ($data['warga_tariff'] ?? 0))
        );
    }

    /**
     * Hilangkan .00 untuk nominal bilangan bulat agar rapi di input number.
     */
    private function normalizeTariffNumber(int|float|string $value): int|float
    {
        $numeric = (float) $value;

        return fmod($numeric, 1.0) === 0.0
            ? (int) $numeric
            : $numeric;
    }

    /**
     * Periksa konflik jadwal dengan sesi reguler dan event lain.
     *
     * Dua rentang bertabrakan jika:
     * existing.start < requested.end
     * dan existing.end > requested.start.
     *
     * Jadwal yang selesai tepat saat jadwal baru dimulai
     * tidak dianggap bertabrakan.
     */
    private function assertNoScheduleConflict(
        string $date,
        string $startTime,
        string $endTime,
        ?string $excludeScheduleId = null
    ): void {
        $start = $startTime . ':00';
        $end = $endTime . ':00';

        // Sesi reguler aktif atau yang sudah memiliki tiket terpakai.
        $regularConflict = DB::table('regular_slots as rs')
            ->whereDate('rs.tanggal', $date)
            ->where(function ($query) {
                // Jangan menimpa slot yang pernah memiliki booking.
                // Kuota terpakai tetap dicek sebagai pengaman tambahan.
                $query->where('rs.kuota_terpakai', '>', 0)
                    ->orWhereExists(function ($bookings) {
                        $bookings->selectRaw('1')
                            ->from('bookings as b')
                            ->whereColumn('b.regular_slot_id', 'rs.id');
                    });
            })
            ->exists();

        if ($regularConflict) {
            throw ValidationException::withMessages([
                'date' => 'Jadwal event bertabrakan dengan '
                    . 'sesi tiket reguler pada tanggal tersebut.',
            ]);
        }

        // Event lain yang berstatus AKTIF.
        $eventQuery = DB::table('event_schedules as es')
            ->join(
                'events as e',
                'e.id',
                '=',
                'es.event_id'
            )
            ->where('e.status', 'AKTIF')
            ->whereDate('es.tanggal', $date)
            ->where('es.jam_mulai', '<', $end)
            ->where('es.jam_selesai', '>', $start);

        // Saat edit, abaikan jadwal yang sedang diedit.
        if ($excludeScheduleId !== null) {
            $eventQuery->where(
                'es.id',
                '!=',
                $excludeScheduleId
            );
        }

        if ($eventQuery->exists()) {
            throw ValidationException::withMessages([
                'date' => 'Jadwal event bertabrakan dengan '
                    . 'event aktif lainnya.',
            ]);
        }
    }

    /**
     * Tarif khusus event yang masih berlaku untuk jenis pengunjung tertentu.
     */
    private function activeEventTariff(
        Event $event,
        string $jenisPengunjung = 'UMUM'
    ): ?TariffReference {
        return TariffReference::query()
            ->where('event_id', $event->id)
            ->where('jenis_pengunjung', $jenisPengunjung)
            ->where('aktif', true)
            ->whereDate('berlaku_mulai', '<=', today())
            ->orderByDesc('berlaku_mulai')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Pertahankan referensi tarif booking sebelumnya.
     */
    private function saveEventTariff(
        Event $event,
        int|float|string $amount,
        string $jenisPengunjung = 'UMUM'
    ): void {
        $tariff = $this->activeEventTariff($event, $jenisPengunjung);

        if ($tariff && $tariff->bookings()->exists()) {
            if ((float) $tariff->nominal === (float) $amount) {
                return;
            }

            $tariff->update([
                'aktif' => false,
            ]);

            $tariff = null;
        }

        if ($tariff) {
            $tariff->update([
                'nominal' => $amount,
                'berlaku_mulai' => today()->toDateString(),
                'aktif' => true,
            ]);

            return;
        }

        TariffReference::create([
            'event_id' => $event->id,
            'jenis_pengunjung' => $jenisPengunjung,
            'nominal' => $amount,
            'berlaku_mulai' => today()->toDateString(),
            'aktif' => true,
        ]);
    }

    /**
     * Hapus event beserta jadwal, tarif, dan poster.
     * Ditolak jika event sudah memiliki booking.
     */
    public function destroy(Event $event)
    {
        $posterPath = $event->gambar;
        $eventName = $event->nama_event;

        $deleted = DB::transaction(function () use ($event) {
            // Kunci jadwal agar tidak ada booking baru masuk selama proses hapus.
            $schedules = $event->schedules()->lockForUpdate()->get();

            $hasScheduleBookings = $schedules->contains(
                fn (EventSchedule $schedule) => (int) $schedule->kuota_terpakai > 0
                    || $schedule->bookings()->exists()
            );

            $tariffs = TariffReference::query()
                ->where('event_id', $event->id)
                ->get();

            $hasTariffBookings = $tariffs->contains(
                fn (TariffReference $tariff) => $tariff->bookings()->exists()
            );

            if ($hasScheduleBookings || $hasTariffBookings) {
                return false;
            }

            TariffReference::query()->where('event_id', $event->id)->delete();
            $event->schedules()->delete();
            $event->delete();

            return true;
        });

        if (!$deleted) {
            return redirect()
                ->route('admin.events.index')
                ->with('error', 'Event "' . $eventName . '" tidak dapat dihapus karena sudah memiliki booking.');
        }

        // Hapus poster setelah transaksi berhasil.
        if ($posterPath && Storage::disk('public')->exists($posterPath)) {
            Storage::disk('public')->delete($posterPath);
        }

        return redirect()
            ->route('admin.events.index')
            ->with('success', 'Event "' . $eventName . '" berhasil dihapus.');
    }
}
