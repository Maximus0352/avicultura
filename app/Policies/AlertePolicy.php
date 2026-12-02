<?php

namespace App\Policies;

use App\Models\Alerte;
use App\Models\User;

class AlertePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->estResponsable() || $user->estAgent();
    }

    public function marquerLue(User $user, Alerte $alerte): bool
    {
        return $user->estResponsable()
            && (int) $user->exploitation_id === (int) $alerte->exploitation_id;
    }
}