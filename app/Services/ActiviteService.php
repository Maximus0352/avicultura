<?php

namespace App\Services;

use App\Models\Activite;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ActiviteService
{
    public function __construct(private ControleBande $controle)
    {
    }

    public function creer(User $acteur, array $donnees): Activite
    {
        return DB::transaction(function () use ($acteur, $donnees) {
            $bande = $this->controle->bandeEnCours((int) $donnees['bande_id']);

            $this->controle->verifierDate($bande, $donnees['date_activite'], 'date_activite');

            return Activite::create([
                ...$donnees,
                'exploitation_id' => $acteur->exploitation_id,
                'user_id' => $acteur->id,
            ]);
        });
    }

    public function modifier(Activite $activite, array $donnees): Activite
    {
        return DB::transaction(function () use ($activite, $donnees) {
            $bande = $this->controle->bandeEnCours($activite->bande_id);

            $this->controle->verifierDate($bande, $donnees['date_activite'], 'date_activite');

            $activite->update($donnees);

            return $activite;
        });
    }
}