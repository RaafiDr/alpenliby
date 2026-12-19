<?php

namespace App\Policies;

use App\Models\LoanItem;
use App\Models\User;

class LoanItemPolicy
{
    /**
     * Determine whether the portal user can renew the given loan item.
     */
    public function renew(User $user, LoanItem $loanItem): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isStaff()) {
            return true;
        }

        $memberId = $user->member?->id;

        return $memberId !== null && $loanItem->loan?->member_id === $memberId;
    }
}
