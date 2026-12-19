<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    /**
     * Determine whether the user can cancel the given reservation.
     */
    public function cancel(User $user, Reservation $reservation): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isStaff()) {
            return true;
        }

        $memberId = $user->member?->id;

        return $memberId !== null && $reservation->member_id === $memberId;
    }
}
