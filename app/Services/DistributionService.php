<?php

namespace App\Services;

use App\Models\DistributionAliment;
use App\Models\Intrant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DistributionService
{
    public function __construct(private ControleBande $controle, private StockService $stock)
    {
    }

    public function creer(User $acteur, array $donnees): DistributionAliment
    {
        return DB::transaction(function () use ($acteur, $donnees) {
            $bande = $this->controle->bandeEnCours((int) $donnees['bande_id']);

            $this->controle->verifierDate($bande, $donnees['date_distribution'], 'date_distribution');

            $intrant = Intrant::whereKey((int) $donnees['intrant_id'])->lockForUpdate()->first();

            if ($intrant === null) {
                throw ValidationException::withMessages(['intrant_id' => 'Intrant introuvable.']);
            }

            if (! $intrant->estAliment()) {
                throw ValidationException::withMessages([
                    'intrant_id' => 'Seul un intrant de catégorie aliment peut être distribué.',
                ]);
            }

            $quantite = number_format((float) $donnees['quantite'], 3, '.', '');

            $distribution = DistributionAliment::create([
                'exploitation_id' => $acteur->exploitation_id,
                'bande_id' => $bande->id,
                'intrant_id' => $intrant->id,
                'user_id' => $acteur->id,
                'date_distribution' => $donnees['date_distribution'],
                'quantite' => $quantite,
                'observation' => $donnees['observation'] ?? null,
            ]);

            $this->stock->sortie($acteur, $intrant, $quantite, 'Distribution bande ' . $bande->code, $distribution->id);

            return $distribution;
        });
    }
}