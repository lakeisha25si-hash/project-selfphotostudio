<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan ringkasan metrik operasional, tren mingguan, dan antrean konfirmasi admin.
     */
    public function index(): View
    {
        $now = now();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();

        $monthlyReservationsCount = Reservation::query()
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->count();

        $monthlyRevenue = (int) Payment::query()
            ->where('status', PaymentStatus::Paid)
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->whereHas('reservation', fn ($q) => $q->where('status', '!=', ReservationStatus::Cancelled))
            ->sum('amount');

        $pendingReservationsCount = Reservation::query()
            ->where('status', ReservationStatus::Pending)
            ->count();

        $activePackagesCount = Package::query()->active()->count();

        $currentWeekStart = $now->copy()->startOfWeek();
        $rawWeekly = [];

        for ($i = 5; $i >= 0; $i--) {
            $weekStart = $currentWeekStart->copy()->subWeeks($i);
            $weekEnd = $weekStart->copy()->endOfWeek();

            $rawWeekly[] = [
                'label' => $weekStart->translatedFormat('d M').'–'.$weekEnd->translatedFormat('d M'),
                'count' => Reservation::query()
                    ->whereBetween('created_at', [$weekStart, $weekEnd])
                    ->count(),
            ];
        }

        $maxCount = max(array_column($rawWeekly, 'count'));

        $weeklyStats = array_map(
            fn (array $week): array => [
                'label' => $week['label'],
                'count' => $week['count'],
                'heightPercent' => $maxCount > 0 ? (int) round(($week['count'] / $maxCount) * 100) : 0,
            ],
            $rawWeekly,
        );

        $pendingReservations = Reservation::query()
            ->where('status', ReservationStatus::Pending)
            ->with([
                'user',
                'package.service',
                'schedule',
                'payments' => fn ($q) => $q->latest('id'),
            ])
            ->latest('id')
            ->take(8)
            ->get();

        return view('admin.dashboard', compact(
            'monthlyReservationsCount',
            'monthlyRevenue',
            'pendingReservationsCount',
            'activePackagesCount',
            'weeklyStats',
            'pendingReservations',
        ));
    }
}
