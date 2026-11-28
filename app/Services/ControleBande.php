<?php

namespace App\Services;

use App\Models\BandeElevage;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class ControleBande
{
    public function bandeEnCours(int $id): BandeElevage
    {
        $bande = BandeElevage::whereKey($id)->lockForUpdate()->first();

        if ($bande === null) {
            throw ValidationException::withMessages(['bande_id' => 'Bande introuvable.']);
        }

        if ($bande->statut !== 'en_cours') {
            throw ValidationException::withMessages([
                'bande_id' => 'Les opérations ne sont possibles que sur une bande en cours.',
            ]);
        }

        return $bande;
    }

    public function verifierDate(BandeElevage $bande, string $date, string $champ): void
    {
        $jour = Carbon::parse($date)->startOfDay();

        if ($jour->lt($bande->date_debut) || $jour->gt(Carbon::today())) {
            throw ValidationException::withMessages([
                $champ => 'La date doit être comprise entre le début de la bande ('
                    . $bande->date_debut->format('d/m/Y') . ') et aujourd\'hui.',
            ]);
        }
    }
}