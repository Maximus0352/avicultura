<?php

namespace App\Services;

use App\Events\StockModifie;
use App\Models\Intrant;
use App\Models\MouvementStock;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function entree(User $acteur, Intrant $intrant, string|int|float $quantite, ?string $motif = null): MouvementStock
    {
        return $this->appliquer($acteur, $intrant->id, 'entree', null, $quantite, $motif, null);
    }

    public function sortie(
        User $acteur,
        Intrant $intrant,
        string|int|float $quantite,
        ?string $motif = null,
        ?int $distributionId = null
    ): MouvementStock {
        return $this->appliquer($acteur, $intrant->id, 'sortie', null, $quantite, $motif, $distributionId);
    }

    public function ajustement(
        User $acteur,
        Intrant $intrant,
        string|int|float $quantite,
        string $sens,
        string $motif
    ): MouvementStock {
        if (! in_array($sens, ['augmentation', 'diminution'], true)) {
            throw ValidationException::withMessages(['sens_ajustement' => 'Le sens de l\'ajustement est invalide.']);
        }

        if (trim($motif) === '') {
            throw ValidationException::withMessages(['motif' => 'Le motif est obligatoire pour un ajustement.']);
        }

        return $this->appliquer($acteur, $intrant->id, 'ajustement', $sens, $quantite, $motif, null);
    }

    private function appliquer(
        User $acteur,
        int $intrantId,
        string $type,
        ?string $sens,
        string|int|float $quantite,
        ?string $motif,
        ?int $distributionId
    ): MouvementStock {
        $milliemes = $this->enMilliemes($quantite);

        return DB::transaction(function () use ($acteur, $intrantId, $type, $sens, $milliemes, $motif, $distributionId) {
            $intrant = Intrant::whereKey($intrantId)->lockForUpdate()->first();

            if ($intrant === null) {
                throw ValidationException::withMessages(['intrant_id' => 'Intrant introuvable.']);
            }

            if (! $intrant->actif) {
                throw ValidationException::withMessages([
                    'intrant_id' => 'Cet intrant est inactif : aucun mouvement n\'est possible.',
                ]);
            }

            $retrait = $type === 'sortie' || ($type === 'ajustement' && $sens === 'diminution');
            $disponible = $this->enMilliemes($intrant->stock_actuel, true);

            if ($retrait && $milliemes > $disponible) {
                throw ValidationException::withMessages([
                    'quantite' => 'Stock insuffisant : ' . Intrant::formater($disponible / 1000) . ' ' . $intrant->unite . ' disponible(s).',
                ]);
            }

            $variation = number_format(($retrait ? -$milliemes : $milliemes) / 1000, 3, '.', '');

            DB::update('update intrants set stock_actuel = stock_actuel + ? where id = ?', [$variation, $intrant->id]);

            $mouvement = MouvementStock::create([
                'exploitation_id' => $acteur->exploitation_id,
                'intrant_id' => $intrant->id,
                'user_id' => $acteur->id,
                'type' => $type,
                'sens_ajustement' => $sens,
                'quantite' => number_format($milliemes / 1000, 3, '.', ''),
                'motif' => $motif,
                'distribution_id' => $distributionId,
            ]);

            StockModifie::dispatch($intrant->id);

            return $mouvement;
        });
    }

    private function enMilliemes(string|int|float $valeur, bool $autoriseZero = false): int
    {
        $milliemes = (int) round((float) $valeur * 1000);

        if ($milliemes < 0 || ($milliemes === 0 && ! $autoriseZero)) {
            throw ValidationException::withMessages(['quantite' => 'La quantité doit être strictement positive.']);
        }

        return $milliemes;
    }
}