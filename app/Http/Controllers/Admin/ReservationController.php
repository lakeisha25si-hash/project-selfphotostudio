<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifyPaymentRequest;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReservationController extends Controller
{
    /**
     * Tampilkan daftar reservasi pelanggan dengan pencarian, filter status, dan filter layanan.
     */
    public function index(Request $request): View
    {
        $rawSearch = $request->query('q', '');
        $search = is_scalar($rawSearch) ? trim((string) $rawSearch) : '';

        $rawStatus = $request->query('status', '');
        $selectedStatus = is_scalar($rawStatus) ? ReservationStatus::tryFrom((string) $rawStatus) : null;

        $serviceParam = $request->query('service');
        $selectedServiceId = (is_int($serviceParam) || is_string($serviceParam))
            && filter_var($serviceParam, FILTER_VALIDATE_INT) !== false
            && (int) $serviceParam > 0
            ? (int) $serviceParam
            : null;

        $reservationsQuery = Reservation::query()
            ->with([
                'user',
                'package.service',
                'schedule',
                'location',
                'payments' => fn ($q) => $q->with('verifier')->latest('id'),
            ]);

        if ($search !== '') {
            $reservationsQuery->where(function (Builder $query) use ($search): void {
                $query->where('code', 'like', '%'.$search.'%')
                    ->orWhere('customer_name', 'like', '%'.$search.'%')
                    ->orWhere('customer_email', 'like', '%'.$search.'%')
                    ->orWhere('customer_phone', 'like', '%'.$search.'%')
                    ->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                        $userQuery->where('name', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%');
                    });
            });
        }

        if ($selectedStatus !== null) {
            $reservationsQuery->where('status', $selectedStatus->value);
        }

        if ($selectedServiceId !== null) {
            $reservationsQuery->whereHas('package', fn (Builder $query) => $query->where('service_id', $selectedServiceId));
        }

        $reservations = $reservationsQuery
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $services = Service::query()->orderBy('id')->get();
        $statuses = ReservationStatus::cases();

        return view('admin.reservations.index', compact(
            'reservations',
            'services',
            'statuses',
            'search',
            'selectedStatus',
            'selectedServiceId',
        ));
    }

    /**
     * Konfirmasi reservasi yang masih menunggu.
     */
    public function confirm(Reservation $reservation): RedirectResponse
    {
        if ($reservation->status !== ReservationStatus::Pending) {
            return back()->with('error', 'Hanya reservasi berstatus menunggu yang dapat dikonfirmasi.');
        }

        $reservation->update(['status' => ReservationStatus::Confirmed]);

        return back()->with('success', 'Reservasi '.$reservation->code.' berhasil dikonfirmasi.');
    }

    /**
     * Tolak atau batalkan reservasi dan buka kembali slot jadwal terkait secara atomik.
     */
    public function cancel(Reservation $reservation): RedirectResponse
    {
        if (in_array($reservation->status, [ReservationStatus::Completed, ReservationStatus::Cancelled], true)) {
            return back()->with('error', 'Reservasi yang sudah selesai atau dibatalkan tidak dapat ditolak.');
        }

        DB::transaction(function () use ($reservation): void {
            $schedule = Schedule::query()
                ->whereKey($reservation->schedule_id)
                ->lockForUpdate()
                ->first();

            $reservation->update(['status' => ReservationStatus::Cancelled]);

            if ($schedule !== null) {
                $schedule->update(['is_available' => true]);
            }
        });

        return back()->with('success', 'Reservasi '.$reservation->code.' berhasil ditolak dan slot jadwal dibuka kembali.');
    }

    /**
     * Tandai reservasi terkonfirmasi sebagai selesai.
     */
    public function complete(Reservation $reservation): RedirectResponse
    {
        if ($reservation->status !== ReservationStatus::Confirmed) {
            return back()->with('error', 'Hanya reservasi yang sudah dikonfirmasi yang dapat ditandai selesai.');
        }

        $reservation->update(['status' => ReservationStatus::Completed]);

        return back()->with('success', 'Reservasi '.$reservation->code.' berhasil ditandai selesai.');
    }

    /**
     * Verifikasi pembayaran pelanggan menjadi lunas atau ditolak beserta catatan auditnya.
     */
    public function verifyPayment(VerifyPaymentRequest $request, Payment $payment): RedirectResponse
    {
        $status = PaymentStatus::from($request->validated('status'));
        $verifiedAt = now();

        if ($status === PaymentStatus::Paid) {
            $payment->update([
                'status' => PaymentStatus::Paid,
                'paid_at' => $verifiedAt,
                'verified_by' => $request->user()->id,
                'verified_at' => $verifiedAt,
                'rejection_reason' => null,
            ]);

            return back()->with('success', 'Pembayaran berhasil diverifikasi sebagai lunas.');
        }

        $payment->update([
            'status' => PaymentStatus::Rejected,
            'paid_at' => null,
            'verified_by' => $request->user()->id,
            'verified_at' => $verifiedAt,
            'rejection_reason' => $request->validated('rejection_reason'),
        ]);

        return back()->with('success', 'Pembayaran ditandai ditolak.');
    }
}
