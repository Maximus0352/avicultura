<?php

namespace App\Services;

use App\Models\BandeElevage;
use Illuminate\Support\Carbon;

class PredictionPoidsService
{
    private ?array $modele = null;
    private bool $charge = false;

    public function disponible(): bool
    {
        return $this->charger() !== null;
    }

    public function predire(float $age, float $remplissage, float $mortalite): float
    {
        $modele = $this->charger();

        if ($modele === null) {
            throw new \RuntimeException('Modèle de prédiction indisponible.');
        }

        $x = [];
        for ($k = 1; $k <= $modele['degre']; $k++) {
            $x[] = ($age / $modele['echelle_age']) ** $k;
        }
        $x[] = $remplissage;
        $x[] = $mortalite;

        $somme = $modele['beta'][0];
        foreach ($x as $j => $valeur) {
            $somme += $modele['beta'][$j + 1] * (($valeur - $modele['mu'][$j]) / $modele['sigma'][$j]);
        }

        return (float) $somme;
    }

    public function dansLaPlage(float $age): bool
    {
        $modele = $this->charger();

        return $modele !== null && $age >= $modele['age_min'] && $age <= $modele['age_max'];
    }

    public function pourBande(BandeElevage $bande): ?array
    {
        $modele = $this->charger();

        if ($modele === null || ! in_array($bande->statut, ['en_cours', 'terminee'], true)) {
            return null;
        }

        $capacite = (int) $bande->poulailler->capacite;

        if ($capacite <= 0 || $bande->effectif_initial <= 0) {
            return null;
        }

        $remplissage = $bande->effectif_initial / $capacite;
        $mortalites = $bande->mortalites()->get(['quantite', 'date_mortalite']);
        $cumul = fn (Carbon $date) => $mortalites
            ->filter(fn ($mortalite) => $mortalite->date_mortalite->lte($date))
            ->sum('quantite') / $bande->effectif_initial * 100;

        $lignes = [];
        foreach ($bande->pesees()->orderBy('date_pesee')->get() as $pesee) {
            $age = $this->jours($bande->date_debut, $pesee->date_pesee);
            $reel = (float) $pesee->poids_moyen;
            $predit = $this->dansLaPlage($age)
                ? max(0.0, $this->predire($age, $remplissage, $cumul($pesee->date_pesee)))
                : null;

            $lignes[] = [
                'date' => $pesee->date_pesee,
                'age' => $age,
                'reel' => $reel,
                'predit' => $predit,
                'ecart' => ($predit !== null && $predit > 0) ? round(($reel - $predit) / $predit * 100, 1) : null,
            ];
        }

        $comparables = array_values(array_filter($lignes, fn ($ligne) => $ligne['ecart'] !== null));
        $dernier = end($comparables);
        $mortaliteActuelle = $cumul(Carbon::today());

        $futur = null;
        $ageActuel = $this->jours($bande->date_debut, Carbon::today());

        if ($bande->statut === 'en_cours' && $this->dansLaPlage($ageActuel)) {
            $futur = [
                'age' => $ageActuel,
                'maintenant' => max(0.0, $this->predire($ageActuel, $remplissage, $mortaliteActuelle)),
                'dans_7_jours' => $this->dansLaPlage($ageActuel + 7)
                    ? max(0.0, $this->predire($ageActuel + 7, $remplissage, $mortaliteActuelle))
                    : null,
            ];
        }

        $ages = [];
        $poids = [];
        for ($age = $modele['age_min']; $age <= $modele['age_max']; $age += 2) {
            $ages[] = $age;
            $poids[] = round(max(0.0, $this->predire($age, $remplissage, $mortaliteActuelle)), 3);
        }

        return [
            'lignes' => $lignes,
            'futur' => $futur,
            'retard' => $dernier !== false && $dernier['ecart'] < -10,
            'courbe' => ['ages' => $ages, 'poids' => $poids],
            'metriques' => $modele['metriques'],
        ];
    }

    private function jours(Carbon $debut, Carbon $fin): int
    {
        return (int) round(abs($debut->copy()->startOfDay()->diffInDays($fin->copy()->startOfDay())));
    }

    private function charger(): ?array
    {
        if ($this->charge) {
            return $this->modele;
        }

        $this->charge = true;
        $chemin = (string) config('ml.modele');

        if (! is_file($chemin)) {
            return null;
        }

        $donnees = json_decode((string) file_get_contents($chemin), true);

        foreach (['degre', 'echelle_age', 'age_min', 'age_max', 'mu', 'sigma', 'beta', 'metriques'] as $cle) {
            if (! is_array($donnees) || ! array_key_exists($cle, $donnees)) {
                return null;
            }
        }

        return $this->modele = $donnees;
    }
}