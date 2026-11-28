<?php

namespace App\Services;

use App\Models\HistoriqueModification;
use App\Models\User;

class HistoriqueService
{
    public function enregistrer(User $acteur, string $table, int $enregistrementId, array $anciennes, array $nouvelles): HistoriqueModification
    {
        return HistoriqueModification::create([
            'exploitation_id' => $acteur->exploitation_id,
            'user_id' => $acteur->id,
            'table_concernee' => $table,
            'enregistrement_id' => $enregistrementId,
            'anciennes_valeurs' => $anciennes,
            'nouvelles_valeurs' => $nouvelles,
            'date_modification' => now(),
        ]);
    }
}