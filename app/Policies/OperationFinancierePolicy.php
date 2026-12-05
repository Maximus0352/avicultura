<?php

namespace App\Policies;

use App\Models\OperationFinanciere;
use App\Models\User;

class OperationFinancierePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->estResponsable();
    }

    public function create(User $user): bool
    {
        return $user->estResponsable();
    }
}