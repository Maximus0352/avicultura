<?php

namespace App\Policies;

use App\Models\ObservationSanitaire;
use App\Models\User;

class ObservationSanitairePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->estResponsable() || $user->estAgent();
    }

    public function create(User $user): bool
    {
        return $user->estResponsable() || $user->estAgent();
    }

    public function view(User $user, ObservationSanitaire $observation): bool
    {
        if ((int) $user->exploitation_id !== (int) $observation->exploitation_id) {
            return false;
        }

        return $user->estResponsable()
            || ($user->estAgent() && (int) $observation->user_id === (int) $user->id);
    }
}