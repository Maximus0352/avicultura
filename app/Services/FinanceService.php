<?php

namespace App\Services;

use App\Models\OperationFinanciere;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinanceService
{
    public function creer(User $acteur, array $donnees): OperationFinanciere
    {
        $bandeId = $donnees['bande_id'] ?? null;
        $activiteId = $donnees['activite_id'] ?? null;

        if ($activiteId !== null) {
            $activite = \App\Models\Activite::find($activiteId);

            if ($activite === null) {
                throw ValidationException::withMessages(['activite_id' => 'Activité introuvable.']);
            }

            $bandeId = $activite->bande_id;
        }

        return DB::transaction(fn () => OperationFinanciere::create([
            'exploitation_id' => $acteur->exploitation_id,
            'bande_id' => $bandeId,
            'activite_id' => $activiteId,
            'user_id' => $acteur->id,
            'type' => $donnees['type'],
            'categorie' => $donnees['categorie'],
            'montant' => number_format((float) $donnees['montant'], 2, '.', ''),
            'date_operation' => $donnees['date_operation'],
            'description' => $donnees['description'] ?? null,
        ]));
    }

    public function totaux(Builder $requete): array
    {
        $ligne = (clone $requete)->reorder()
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'recette' THEN montant END), 0) AS recettes")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'depense' THEN montant END), 0) AS depenses")
            ->first();

        $recettes = (float) $ligne->recettes;
        $depenses = (float) $ligne->depenses;

        return ['recettes' => $recettes, 'depenses' => $depenses, 'solde' => round($recettes - $depenses, 2)];
    }
}