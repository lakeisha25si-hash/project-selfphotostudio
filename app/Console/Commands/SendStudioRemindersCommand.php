<?php

namespace App\Console\Commands;

use App\Enums\ReservationStatus;
use App\Enums\ServiceType;
use App\Models\Reservation;
use App\Services\ReservationNotificationService;
use Illuminate\Console\Command;

class SendStudioRemindersCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'kokoroom:send-studio-reminders';

    /**
     * @var string
     */
    protected $description = 'Kirim email pengingat jadwal sesi Studio untuk hari ini dan besok.';

    public function handle(ReservationNotificationService $notifier): int
    {
        $reservations = Reservation::query()
            ->with(['user', 'package.service', 'schedule', 'location', 'resultFiles'])
            ->where('status', ReservationStatus::Confirmed->value)
            ->whereHas('package.service', fn ($q) => $q->where('type', ServiceType::Studio->value))
            ->whereHas('schedule', fn ($q) => $q->whereBetween('date', [
                today()->toDateString(),
                today()->addDay()->toDateString(),
            ]))
            ->get();

        $sent = 0;

        foreach ($reservations as $reservation) {
            if ($notifier->notifyStudioReminder($reservation)) {
                $sent++;
            }
        }

        $this->info("Terkirim {$sent} pengingat jadwal studio.");

        return self::SUCCESS;
    }
}
