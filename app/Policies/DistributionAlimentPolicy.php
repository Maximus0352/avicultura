<?php

namespace App\Policies;

use App\Models\DistributionAliment;
use App\Models\User;

class DistributionAlimentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->estResponsable() || $user->estAgent();
    }

    public function create(User $user): bool
    {
        return $user->estResponsable() || $user->estAgent();
    }
}