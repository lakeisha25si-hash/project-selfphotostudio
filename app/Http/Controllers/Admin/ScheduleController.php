<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreScheduleRequest;
use App\Models\Schedule;
use App\Models\Service;
use Carbon\Carbon;
use DateTimeImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    /**
     * Tampilkan daftar slot jadwal per tanggal dan matriks mingguan dengan filter layanan opsional.
     */
    public function index(Request $request): View
    {
        $serviceParam = $request->query('service');
        $selectedServiceId = (is_int($serviceParam) || is_string($serviceParam))
            && filter_var($serviceParam, FILTER_VALIDATE_INT) !== false
            && (int) $serviceParam > 0
            ? (int) $serviceParam
            : null;

        $selectedDate = $this->resolveSelectedDate($request->query('date'));

        $services = Service::query()->orderBy('id')->get();

        $schedulesQuery = Schedule::query()
            ->with(['service', 'activeReservation.user'])
            ->withCount('reservations')
            ->whereDate('date', $selectedDate);

        if ($selectedServiceId !== null) {
            $schedulesQuery->where('service_id', $selectedServiceId);
        }

        $schedules = $schedulesQuery
            ->orderBy('service_id')
            ->orderBy('start_time')
            ->get();

        $weekStart = Carbon::parse($selectedDate)->startOfWeek(Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);
        $weekDays = collect(range(0, 6))->map(fn (int $offset) => $weekStart->copy()->addDays($offset));
        $prevWeekDate = $weekStart->copy()->subWeek()->toDateString();
        $nextWeekDate = $weekStart->copy()->addWeek()->toDateString();

        $weeklySchedulesQuery = Schedule::query()
            ->with(['service', 'activeReservation.user'])
            ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()]);

        if ($selectedServiceId !== null) {
            $weeklySchedulesQuery->where('service_id', $selectedServiceId);
        }

        $weeklySchedules = $weeklySchedulesQuery
            ->orderBy('start_time')
            ->orderBy('service_id')
            ->get();

        $weeklyTimeSlots = $weeklySchedules
            ->pluck('time_range')
            ->unique()
            ->values();

        $weeklyMatrix = [];

        foreach ($weeklyTimeSlots as $timeRange) {
            $weeklyMatrix[$timeRange] = [];

            foreach ($weekDays as $day) {
                $weeklyMatrix[$timeRange][$day->toDateString()] = collect();
            }
        }

        foreach ($weeklySchedules as $schedule) {
            $dateKey = $schedule->date->toDateString();
            $weeklyMatrix[$schedule->time_range][$dateKey]->push($schedule);
        }

        return view('admin.schedules.index', compact(
            'services',
            'schedules',
            'selectedServiceId',
            'selectedDate',
            'weekStart',
            'weekEnd',
            'weekDays',
            'prevWeekDate',
            'nextWeekDate',
            'weeklyTimeSlots',
            'weeklyMatrix',
        ));
    }

    /**
     * Simpan slot jadwal baru yang telah tervalidasi bebas bentrok.
     */
    public function store(StoreScheduleRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Schedule::query()->create([
            'service_id' => $validated['service_id'],
            'date' => $validated['date'],
            'start_time' => $validated['start_time'].':00',
            'end_time' => $validated['end_time'].':00',
            'is_available' => true,
        ]);

        return redirect()
            ->route('admin.schedules.index', [
                'date' => $validated['date'],
                'service' => $validated['service_id'],
            ])
            ->with('success', 'Slot jadwal baru berhasil ditambahkan.');
    }

    /**
     * Buka atau tutup ketersediaan slot yang tidak sedang dipesan.
     */
    public function toggle(Schedule $schedule): RedirectResponse
    {
        $updatedAvailability = DB::transaction(function () use ($schedule): ?bool {
            $locked = Schedule::query()
                ->whereKey($schedule->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->activeReservation()->exists()) {
                return null;
            }

            $nextState = ! $locked->is_available;
            $locked->update(['is_available' => $nextState]);

            return $nextState;
        });

        if ($updatedAvailability === null) {
            return back()->with('error', 'Slot yang sedang dipesan tidak dapat diubah.');
        }

        $statusLabel = $updatedAvailability ? 'dibuka' : 'ditutup';

        return back()->with('success', "Status slot jadwal berhasil {$statusLabel}.");
    }

    /**
     * Hapus slot jadwal yang belum memiliki riwayat reservasi.
     */
    public function destroy(Schedule $schedule): RedirectResponse
    {
        if ($schedule->activeReservation()->exists() || $schedule->reservations()->exists()) {
            return back()->with('error', 'Slot yang memiliki riwayat reservasi tidak dapat dihapus.');
        }

        $schedule->delete();

        return back()->with('success', 'Slot jadwal berhasil dihapus.');
    }

    /**
     * Pastikan tanggal terpilih valid dalam format Y-m-d; jika tidak, gunakan tanggal hari ini.
     */
    private function resolveSelectedDate(mixed $rawDate): string
    {
        if (is_string($rawDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate) === 1) {
            $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $rawDate);

            if ($parsed !== false && $parsed->format('Y-m-d') === $rawDate) {
                return $rawDate;
            }
        }

        return today()->toDateString();
    }
}
