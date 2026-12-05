<?php

namespace App\Services;

use App\Models\Alerte;
use App\Models\BandeElevage;
use App\Models\Intrant;
use App\Models\Mortalite;
use App\Models\OperationFinanciere;
use App\Models\Poulailler;

class DashboardService
{
    public function __construct(private EffectifService $effectifs, private FinanceService $finances)
    {
    }

    public function responsable(int $fermeId, string $du, string $au): array
    {
        return DashboardCache::souvenir($fermeId, "{$du}:{$au}", 300, function () use ($du, $au) {
            $bandes = $this->effectifs->bandesEnCoursAvecVivant();
            $vivant = (int) $bandes->sum('vivant');
            $initial = (int) $bandes->sum('effectif_initial');
            $morts = (int) Mortalite::whereIn('bande_id', $bandes->pluck('id'))
                ->whereBetween('date_mortalite', [$du, $au])
                ->sum('quantite');
            $capacite = (int) Poulailler::where('etat', 'actif')->sum('capacite');

            $periode = fn () => OperationFinanciere::query()
                ->whereDate('date_operation', '>=', $du)
                ->whereDate('date_operation', '<=', $au);

            $semaines = $periode()
                ->selectRaw('DATE_SUB(date_operation, INTERVAL WEEKDAY(date_operation) DAY) AS semaine, type, SUM(montant) AS total')
                ->groupBy('semaine', 'type')
                ->orderBy('semaine')
                ->get();

            $etiquettes = $semaines->pluck('semaine')->unique()->values();

            return [
                'poulaillers' => Poulailler::count(),
                'bandes_en_cours' => $bandes->count(),
                'bandes_terminees' => BandeElevage::where('statut', 'terminee')->count(),
                'effectif_vivant' => $vivant,
                'stocks_critiques' => Intrant::where('actif', true)->whereColumn('stock_actuel', '<=', 'seuil_critique')->count(),
                'alertes_actives' => Alerte::whereIn('statut', ['non_lue', 'lue'])->count(),
                'taux_mortalite' => $initial > 0 ? round($morts / $initial * 100, 2) : 0.0,
                'taux_occupation' => $capacite > 0 ? round($vivant / $capacite * 100, 1) : 0.0,
                'finances' => $this->finances->totaux($periode()),
                'graphique' => [
                    'labels' => $etiquettes->map(fn ($semaine) => date('d/m', strtotime((string) $semaine)))->all(),
                    'recettes' => $etiquettes->map(fn ($s) => (float) $semaines->where('semaine', $s)->where('type', 'recette')->sum('total'))->all(),
                    'depenses' => $etiquettes->map(fn ($s) => (float) $semaines->where('semaine', $s)->where('type', 'depense')->sum('total'))->all(),
                ],
            ];
        });
    }
}