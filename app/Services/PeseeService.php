<?php

namespace App\Services;

use App\Models\BandeElevage;
use App\Models\Pesee;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeseeService
{
    public function __construct(
        private HistoriqueService $historique,
        private EffectifService $effectifs,
        private ControleBande $controle
    ) {
    }

    public function creer(User $acteur, array $donnees): Pesee
    {
        return DB::transaction(function () use ($acteur, $donnees) {
            $bande = $this->controle->bandeEnCours((int) $donnees['bande_id']);

            $this->controle->verifierDate($bande, $donnees['date_pesee'], 'date_pesee');
            $this->verifierNombre($bande, (int) $donnees['nombre_sujets'], $donnees['date_pesee']);

            return Pesee::create([
                ...$donnees,
                'poids_moyen' => $this->poids($donnees['poids_moyen']),
                'exploitation_id' => $acteur->exploitation_id,
                'user_id' => $acteur->id,
            ]);
        });
    }

    public function corriger(User $acteur, Pesee $pesee, array $donnees): Pesee
    {
        return DB::transaction(function () use ($acteur, $pesee, $donnees) {
            $bande = $this->controle->bandeEnCours($pesee->bande_id);
            $courante = Pesee::whereKey($pesee->id)->lockForUpdate()->firstOrFail();

            $anciennes = [
                'date_pesee' => $courante->date_pesee->toDateString(),
                'nombre_sujets' => (int) $courante->nombre_sujets,
                'poids_moyen' => $this->poids($courante->poids_moyen),
                'observation' => $courante->observation,
            ];
            $nouvelles = [
                'date_pesee' => Carbon::parse($donnees['date_pesee'])->toDateString(),
                'nombre_sujets' => (int) $donnees['nombre_sujets'],
                'poids_moyen' => $this->poids($donnees['poids_moyen']),
                'observation' => $donnees['observation'] ?? null,
            ];

            if ($anciennes === $nouvelles) {
                return $courante;
            }

            $this->controle->verifierDate($bande, $nouvelles['date_pesee'], 'date_pesee');
            $this->verifierNombre($bande, $nouvelles['nombre_sujets'], $nouvelles['date_pesee']);

            $courante->update($nouvelles);
            $this->historique->enregistrer($acteur, 'pesees', $courante->id, $anciennes, $nouvelles);

            return $courante;
        });
    }

    private function poids(string|int|float $valeur): string
    {
        return number_format((float) $valeur, 3, '.', '');
    }

    private function verifierNombre(BandeElevage $bande, int $nombre, string $date): void
    {
        $vivant = $this->effectifs->vivant($bande, Carbon::parse($date));

        if ($nombre > $vivant) {
            throw ValidationException::withMessages([
                'nombre_sujets' => 'Le nombre de sujets pesés dépasse l\'effectif vivant à cette date (' . max($vivant, 0) . ').',
            ]);
        }
    }
}