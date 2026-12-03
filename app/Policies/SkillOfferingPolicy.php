<?php

namespace App\Policies;

use App\Models\SkillOffering;
use App\Models\User;

class SkillOfferingPolicy
{
    public function manage(User $user, SkillOffering $skill): bool
    {
        return $user->id === $skill->tutor_id;
    }
}
