<?php

namespace App\Services;

use App\Models\OperationFinanciere;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VenteService
{
    public function __construct(private ControleBande $controle, private EffectifService $effectifs)
    {
    }

    public function creer(User $acteur, array $donnees): Vente
    {
        return DB::transaction(function () use ($acteur, $donnees) {
            $bande = $this->controle->bandeEnCours((int) $donnees['bande_id']);

            $this->controle->verifierDate($bande, $donnees['date_vente'], 'date_vente');

            $nombre = (int) $donnees['nombre_sujets'];
            $reste = $this->effectifs->reste($bande);

            if ($nombre > $reste) {
                throw ValidationException::withMessages([
                    'nombre_sujets' => 'Nombre de sujets trop élevé : au maximum ' . max($reste, 0)
                        . ' sujets peuvent encore être vendus (mortalités et ventes déjà enregistrées comprises).',
                ]);
            }

            $montant = number_format((float) $donnees['montant_total'], 2, '.', '');

            $vente = Vente::create([
                'exploitation_id' => $acteur->exploitation_id,
                'bande_id' => $bande->id,
                'user_id' => $acteur->id,
                'date_vente' => $donnees['date_vente'],
                'nombre_sujets' => $nombre,
                'montant_total' => $montant,
            ]);

            OperationFinanciere::create([
                'exploitation_id' => $acteur->exploitation_id,
                'bande_id' => $bande->id,
                'vente_id' => $vente->id,
                'user_id' => $acteur->id,
                'type' => 'recette',
                'categorie' => 'vente_volailles',
                'montant' => $montant,
                'date_operation' => $donnees['date_vente'],
                'description' => 'Vente de ' . $nombre . ' sujets, bande ' . $bande->code,
            ]);

            return $vente;
        });
    }
}