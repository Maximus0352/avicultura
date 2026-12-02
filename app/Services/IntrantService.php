<?php

namespace App\Services;

use App\Events\StockModifie;
use App\Models\Intrant;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class IntrantService
{
    public function __construct(private StockService $stock)
    {
    }

    public function creer(User $acteur, array $donnees): Intrant
    {
        return DB::transaction(function () use ($acteur, $donnees) {
            $intrant = Intrant::create([
                'exploitation_id' => $acteur->exploitation_id,
                'nom' => $donnees['nom'],
                'categorie' => $donnees['categorie'],
                'unite' => $donnees['unite'],
                'seuil_critique' => $donnees['seuil_critique'],
                'prix_unitaire' => $donnees['prix_unitaire'],
                'actif' => true,
            ]);

            $initial = $donnees['stock_initial'] ?? null;

            if ($initial !== null && (float) $initial > 0) {
                $this->stock->entree($acteur, $intrant, $initial, 'Stock initial');
            } else {
                StockModifie::dispatch($intrant->id);
            }

            return $intrant->refresh();
        });
    }

    public function modifier(Intrant $intrant, array $donnees): Intrant
    {
        return DB::transaction(function () use ($intrant, $donnees) {
            $courant = Intrant::whereKey($intrant->id)->lockForUpdate()->firstOrFail();

            if ($courant->mouvements()->exists()) {
                $donnees = Arr::only($donnees, ['nom', 'seuil_critique', 'prix_unitaire']);
            }

            $courant->update($donnees);

            StockModifie::dispatch($courant->id);

            return $courant;
        });
    }

    public function basculerActif(Intrant $intrant): Intrant
    {
        $intrant->update(['actif' => ! $intrant->actif]);

        return $intrant;
    }
}