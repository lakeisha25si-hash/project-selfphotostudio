<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Tampilkan laporan ringkasan reservasi dan pendapatan bulanan dengan filter layanan opsional.
     */
    public function index(Request $request): View
    {
        $selectedMonth = $this->resolveSelectedMonth($request->query('month'));

        $serviceParam = $request->query('service');
        $selectedServiceId = (is_int($serviceParam) || is_string($serviceParam))
            && filter_var($serviceParam, FILTER_VALIDATE_INT) !== false
            && (int) $serviceParam > 0
            ? (int) $serviceParam
            : null;

        $monthCarbon = Carbon::createFromFormat('!Y-m', $selectedMonth);
        $monthStart = $monthCarbon->copy()->startOfMonth();
        $monthEnd = $monthCarbon->copy()->endOfMonth();

        $reservationsQuery = Reservation::query()
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->when(
                $selectedServiceId !== null,
                fn (Builder $q) => $q->whereHas(
                    'package',
                    fn (Builder $pq) => $pq->where('service_id', $selectedServiceId),
                ),
            );

        $totalReservations = (clone $reservationsQuery)
            ->where('status', '!=', ReservationStatus::Cancelled)
            ->count();

        $paidPaymentsQuery = Payment::query()
            ->where('status', PaymentStatus::Paid)
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->whereHas(
                'reservation',
                fn (Builder $q) => $q
                    ->where('status', '!=', ReservationStatus::Cancelled)
                    ->when(
                        $selectedServiceId !== null,
                        fn (Builder $rq) => $rq->whereHas(
                            'package',
                            fn (Builder $pq) => $pq->where('service_id', $selectedServiceId),
                        ),
                    ),
            );

        $totalRevenue = (int) (clone $paidPaymentsQuery)->sum('amount');
        $paidSessionsCount = (clone $paidPaymentsQuery)->distinct('reservation_id')->count('reservation_id');
        $averagePerSession = $paidSessionsCount > 0 ? (int) round($totalRevenue / $paidSessionsCount) : 0;

        $rows = (clone $reservationsQuery)
            ->with([
                'user',
                'package.service',
                'schedule',
                'location',
                'payments' => fn ($q) => $q->latest('id'),
            ])
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $services = Service::query()->orderBy('id')->get();

        return view('admin.reports.index', compact(
            'services',
            'selectedMonth',
            'selectedServiceId',
            'totalReservations',
            'totalRevenue',
            'paidSessionsCount',
            'averagePerSession',
            'rows',
        ));
    }

    /**
     * Pastikan parameter bulan valid dalam format Y-m; jika tidak, gunakan bulan berjalan.
     */
    private function resolveSelectedMonth(mixed $rawMonth): string
    {
        if (is_string($rawMonth) && preg_match('/^\d{4}-\d{2}$/', $rawMonth) === 1) {
            $parsed = Carbon::createFromFormat('!Y-m', $rawMonth);

            if ($parsed !== false && $parsed->format('Y-m') === $rawMonth) {
                return $rawMonth;
            }
        }

        return now()->format('Y-m');
    }
}
