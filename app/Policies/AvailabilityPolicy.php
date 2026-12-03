<?php

namespace App\Policies;

use App\Models\Availability;
use App\Models\User;

class AvailabilityPolicy
{
    public function manage(User $user, Availability $availability): bool
    {
        return $user->id === $availability->tutor_id;
    }
}
