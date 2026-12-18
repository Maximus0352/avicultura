<?php

namespace App\Services;

use App\Models\ObservationSanitaire;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ObservationSanitaireService
{
    public function __construct(
        private AesEcbService $aes,
        private RsaService $rsaHeritage,
        private ControleBande $controle
    )
    {
    }

    public function creer(User $acteur, array $donnees): ObservationSanitaire
    {
        $paquet = $this->aes->chiffrer(
            $donnees['contenu_observation'],
            $this->contexte((int) $acteur->exploitation_id, (int) $donnees['bande_id'])
        );

        return DB::transaction(function () use ($acteur, $donnees, $paquet) {
            $bande = $this->controle->bandeEnCours((int) $donnees['bande_id']);

            $this->controle->verifierDate($bande, $donnees['date_observation'], 'date_observation');

            return ObservationSanitaire::create([
                'exploitation_id' => $acteur->exploitation_id,
                'bande_id' => $bande->id,
                'user_id' => $acteur->id,
                'contenu_chiffre' => $paquet,
                'date_observation' => $donnees['date_observation'],
            ]);
        });
    }

    public function lire(ObservationSanitaire $observation, User $lecteur): string
    {
        $contexte = $this->contexte((int) $observation->exploitation_id, (int) $observation->bande_id);

        // Les paquets v1 (RSA-OAEP + AES-GCM) restent lisibles tant qu'ils n'ont pas été migrés.
        $texte = AesEcbService::estAuFormatAes($observation->contenu_chiffre)
            ? $this->aes->dechiffrer($observation->contenu_chiffre, $contexte)
            : $this->rsaHeritage->dechiffrer($observation->contenu_chiffre, $contexte);

        Log::info('Observation sanitaire dechiffree', [
            'observation_id' => $observation->id,
            'user_id' => $lecteur->id,
        ]);

        return $texte;
    }

    private function contexte(int $exploitationId, int $bandeId): string
    {
        return $exploitationId . '|' . $bandeId;
    }
}