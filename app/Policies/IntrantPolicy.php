<?php

namespace App\Policies;

use App\Models\Intrant;
use App\Models\User;

class IntrantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->estResponsable();
    }

    public function create(User $user): bool
    {
        return $user->estResponsable();
    }

    public function update(User $user, Intrant $intrant): bool
    {
        return $user->estResponsable()
            && (int) $user->exploitation_id === (int) $intrant->exploitation_id;
    }

    public function changerStatut(User $user, Intrant $intrant): bool
    {
        return $this->update($user, $intrant);
    }
}