<?php

namespace App\Services;

use App\Models\BandeElevage;
use App\Models\Mortalite;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MortaliteService
{
    public function __construct(
        private HistoriqueService $historique,
        private EffectifService $effectifs,
        private ControleBande $controle
    ) {
    }

    public function creer(User $acteur, array $donnees): Mortalite
    {
        return DB::transaction(function () use ($acteur, $donnees) {
            $bande = $this->bandeEnCours((int) $donnees['bande_id']);

            $this->verifierDate($bande, $donnees['date_mortalite']);
            $this->verifierEffectif($bande, (int) $donnees['quantite'], null);

            return Mortalite::create([
                ...$donnees,
                'exploitation_id' => $acteur->exploitation_id,
                'user_id' => $acteur->id,
            ]);
        });
    }

    public function corriger(User $acteur, Mortalite $mortalite, array $donnees): Mortalite
    {
        return DB::transaction(function () use ($acteur, $mortalite, $donnees) {
            $bande = $this->bandeEnCours($mortalite->bande_id);
            $courante = Mortalite::whereKey($mortalite->id)->lockForUpdate()->firstOrFail();

            $anciennes = [
                'date_mortalite' => $courante->date_mortalite->toDateString(),
                'quantite' => (int) $courante->quantite,
                'motif' => $courante->motif,
                'observation' => $courante->observation,
            ];
            $nouvelles = [
                'date_mortalite' => Carbon::parse($donnees['date_mortalite'])->toDateString(),
                'quantite' => (int) $donnees['quantite'],
                'motif' => $donnees['motif'],
                'observation' => $donnees['observation'] ?? null,
            ];

            if ($anciennes === $nouvelles) {
                return $courante;
            }

            $this->verifierDate($bande, $nouvelles['date_mortalite']);
            $this->verifierEffectif($bande, $nouvelles['quantite'], $courante->id);

            $courante->update($nouvelles);
            $this->historique->enregistrer($acteur, 'mortalites', $courante->id, $anciennes, $nouvelles);

            return $courante;
        });
    }

    private function bandeEnCours(int $id): BandeElevage
    {
        return $this->controle->bandeEnCours($id);
    }

    private function verifierDate(BandeElevage $bande, string $date): void
    {
        $this->controle->verifierDate($bande, $date, 'date_mortalite');
    }

    private function verifierEffectif(BandeElevage $bande, int $quantite, ?int $exclureId): void
    {
        $reste = $this->effectifs->reste($bande, $exclureId);

        if ($quantite > $reste) {
            throw ValidationException::withMessages([
                'quantite' => 'Quantité trop élevée : au maximum ' . max($reste, 0)
                    . ' sujets peuvent encore être déclarés morts (mortalités et ventes déjà enregistrées comprises, y compris à des dates postérieures).',
            ]);
        }
    }
}