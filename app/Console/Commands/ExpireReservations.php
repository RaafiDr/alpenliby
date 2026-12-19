<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use App\Services\SystemActor;
use Illuminate\Console\Command;

class ExpireReservations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'library:expire-reservations';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hanguskan reservasi siap-ambil yang melewati batas penahanan';

    /**
     * Execute the console command.
     */
    public function handle(ReservationService $reservationService, SystemActor $systemActor): int
    {
        $expired = $reservationService->expireStaleHolds($systemActor->resolve());

        $this->info("{$expired} reservasi hangus dan antrean dilanjutkan.");

        return self::SUCCESS;
    }
}
