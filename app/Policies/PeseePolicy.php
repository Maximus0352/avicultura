<?php

namespace App\Policies;

use App\Models\Pesee;
use App\Models\User;

class PeseePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->estResponsable() || $user->estAgent();
    }

    public function create(User $user): bool
    {
        return $user->estResponsable() || $user->estAgent();
    }

    public function update(User $user, Pesee $pesee): bool
    {
        return $user->estResponsable()
            && (int) $user->exploitation_id === (int) $pesee->exploitation_id;
    }
}