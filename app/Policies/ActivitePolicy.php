<?php

namespace App\Policies;

use App\Models\Activite;
use App\Models\User;

class ActivitePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->estResponsable() || $user->estAgent();
    }

    public function create(User $user): bool
    {
        return $user->estResponsable() || $user->estAgent();
    }

    public function update(User $user, Activite $activite): bool
    {
        return $user->estResponsable()
            && (int) $user->exploitation_id === (int) $activite->exploitation_id;
    }
}