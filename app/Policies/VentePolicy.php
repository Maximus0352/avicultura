<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vente;

class VentePolicy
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