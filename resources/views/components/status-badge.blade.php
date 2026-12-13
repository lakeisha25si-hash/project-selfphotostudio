@props(['status'])

@php
    [$label, $tone] = match (true) {
        $status instanceof \App\Enums\ReservationStatus => [
            $status->label(),
            match ($status) {
                \App\Enums\ReservationStatus::Pending => 'warning',
                \App\Enums\ReservationStatus::Confirmed => 'info',
                \App\Enums\ReservationStatus::Completed => 'success',
                \App\Enums\ReservationStatus::Cancelled => 'danger',
            },
        ],
        $status instanceof \App\Enums\PaymentStatus => [
            $status->label(),
            match ($status) {
                \App\Enums\PaymentStatus::Pending => 'warning',
                \App\Enums\PaymentStatus::Paid => 'success',
                \App\Enums\PaymentStatus::Rejected => 'danger',
            },
        ],
        default => [(string) $status, 'neutral'],
    };
@endphp

<span {{ $attributes->class(['badge', 'badge-'.$tone]) }}>{{ $label }}</span>
