<?php

namespace App\Policies;

use App\Models\Mortalite;
use App\Models\User;

class MortalitePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->estResponsable() || $user->estAgent();
    }

    public function create(User $user): bool
    {
        return $user->estResponsable() || $user->estAgent();
    }

    public function update(User $user, Mortalite $mortalite): bool
    {
        return $user->estResponsable()
            && (int) $user->exploitation_id === (int) $mortalite->exploitation_id;
    }
}